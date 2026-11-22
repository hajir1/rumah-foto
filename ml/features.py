"""Feature definition shared by dataset generation and training.

The order of FEATURES is the order PHP (App\\Services\\RecommendationService)
uses to build the input vector, so it is exported together with the model.
"""

OCCASIONS = ["sweet17", "family", "prewedding", "personal", "maternity", "group", "graduation", "lamaran", "event", "documentary"]
STYLES = ["classic", "natural", "fantasy", "minimal"]

NUMERIC = ["people", "budget_k", "prints", "wants_mua"]
FEATURES = NUMERIC + [f"occasion_{o}" for o in OCCASIONS] + [f"style_{s}" for s in STYLES]


def encode(row: dict) -> list[float]:
    """Turns one quiz answer set into the model input vector."""
    vector = [
        float(row["people"]),
        float(row["budget_k"]),
        float(row["prints"]),
        1.0 if row["wants_mua"] else 0.0,
    ]
    vector += [1.0 if row["occasion"] == o else 0.0 for o in OCCASIONS]
    vector += [1.0 if row["style"] == s else 0.0 for s in STYLES]
    return vector
