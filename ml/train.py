"""Trains the package recommender and exports it as JSON for Laravel.

The model is a scikit-learn DecisionTreeClassifier. Laravel does not run
Python: the fitted tree (thresholds, children and class distribution per
leaf) is written to ml/models/package_recommender.json and walked by
App\\Services\\RecommendationService. Retrain whenever packages change or
enough real bookings have been collected.

Usage:
    python generate_dataset.py
    python train.py --data data/seed.csv --out models/package_recommender.json
"""

import argparse
import json
from datetime import datetime, timezone
from pathlib import Path

import pandas as pd
from sklearn.metrics import accuracy_score, classification_report
from sklearn.model_selection import cross_val_score, train_test_split
from sklearn.tree import DecisionTreeClassifier

from features import FEATURES, encode


def export_tree(model: DecisionTreeClassifier) -> list[dict]:
    tree = model.tree_
    nodes = []
    for index in range(tree.node_count):
        left, right = int(tree.children_left[index]), int(tree.children_right[index])
        if left == right:  # leaf
            counts = tree.value[index][0]
            total = float(counts.sum())
            nodes.append({"leaf": [round(float(c) / total, 4) for c in counts]})
        else:
            nodes.append({
                "f": int(tree.feature[index]),
                "t": round(float(tree.threshold[index]), 4),
                "l": left,
                "r": right,
            })
    return nodes


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--data", type=Path, default=Path("data/seed.csv"))
    parser.add_argument("--out", type=Path, default=Path("models/package_recommender.json"))
    parser.add_argument("--max-depth", type=int, default=12)
    args = parser.parse_args()

    frame = pd.read_csv(args.data)
    X = [encode(row) for row in frame.to_dict("records")]
    y = frame["package"].tolist()

    X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42, stratify=y)
    model = DecisionTreeClassifier(max_depth=args.max_depth, min_samples_leaf=5, random_state=42)
    model.fit(X_train, y_train)

    test_accuracy = accuracy_score(y_test, model.predict(X_test))
    cv_accuracy = cross_val_score(
        DecisionTreeClassifier(max_depth=args.max_depth, min_samples_leaf=5, random_state=42), X, y, cv=5
    ).mean()
    print(classification_report(y_test, model.predict(X_test), zero_division=0))
    print(f"test accuracy {test_accuracy:.3f} | 5-fold CV accuracy {cv_accuracy:.3f}")

    # Refit on all rows for the exported model.
    model.fit(X, y)

    payload = {
        "model": "DecisionTreeClassifier",
        "trained_at": datetime.now(timezone.utc).isoformat(timespec="seconds"),
        "training_rows": len(y),
        "metrics": {"test_accuracy": round(test_accuracy, 4), "cv_accuracy": round(float(cv_accuracy), 4)},
        "features": FEATURES,
        "classes": [str(c) for c in model.classes_],
        "nodes": export_tree(model),
    }
    args.out.parent.mkdir(parents=True, exist_ok=True)
    args.out.write_text(json.dumps(payload, separators=(",", ":")))
    print(f"exported {len(payload['nodes'])} nodes to {args.out}")


if __name__ == "__main__":
    main()
