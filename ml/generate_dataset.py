"""Generates a starter training set for the package recommender.

Rumah Foto has no booking history yet, so the first model learns from
answers labelled with the studio's own package rules (written with the
owner) plus some noise, so it behaves like real customers who do not always
pick the "textbook" package. Once real bookings exist, export them with
`php artisan ml:export-bookings` and train on that CSV instead.

Usage: python generate_dataset.py --rows 20000 --out data/seed.csv
"""

import argparse
import csv
import random
from pathlib import Path

from features import OCCASIONS, STYLES

NEIGHBOURS = {
    "sweet17-a": ["sweet17-b"],
    "sweet17-b": ["sweet17-a", "sweet17-c"],
    "sweet17-c": ["sweet17-b"],
    "family-a": ["family-b"],
    "family-b": ["family-a", "family-c"],
    "family-c": ["family-b"],
    "prewed-basic": ["prewed-premium"],
    "prewed-premium": ["prewed-basic"],
    "personal-basic": ["sweet17-a"],
    "maternity": ["personal-basic"],
    "group-basic": ["group-large"],
    "group-large": ["group-basic"],
    "lamaran-basic": ["lamaran-premium"],
    "lamaran-premium": ["lamaran-basic"],
    "event-half": ["event-full"],
    "event-full": ["event-half"],
    "documentary-story": ["event-half"],
}


def label(occasion: str, people: int, budget: int, prints: int, wants_mua: bool) -> str:
    """Package the studio would recommend for these answers (budget in thousands of rupiah)."""
    if occasion == "sweet17":
        if budget >= 800 or (people >= 3 and budget >= 700) or prints >= 3:
            return "sweet17-c"
        return "sweet17-b" if budget >= 550 or people == 2 else "sweet17-a"
    if occasion == "family":
        if people > 8:
            return "family-c"
        if people > 5:
            return "family-b"
        if budget >= 700 and prints >= 3:
            return "family-c"
        return "family-b" if budget >= 450 else "family-a"
    if occasion == "prewedding":
        return "prewed-premium" if budget >= 1200 or (wants_mua and prints >= 4) else "prewed-basic"
    if occasion == "maternity":
        return "personal-basic" if budget < 300 and not wants_mua else "maternity"
    if occasion == "group":
        return "group-large" if people > 15 else "group-basic"
    if occasion == "lamaran":
        return "lamaran-premium" if budget >= 2000 or prints >= 4 else "lamaran-basic"
    if occasion == "event":
        return "event-full" if people > 100 or budget >= 2500 else "event-half"
    if occasion == "documentary":
        return "documentary-story"
    if occasion == "graduation":
        if people <= 2:
            return "sweet17-a" if wants_mua and budget >= 400 else "personal-basic"
        if people <= 5:
            return "family-a"
        return "family-b" if people <= 8 else "family-c"
    # personal
    if wants_mua and budget >= 400:
        return "sweet17-a"
    return "personal-basic"


def sample(rng: random.Random) -> dict:
    occasion = rng.choice(OCCASIONS)
    people = {
        "sweet17": lambda: rng.choice([1, 1, 1, 2, 3, 4]),
        "family": lambda: rng.randint(2, 15),
        "prewedding": lambda: 2,
        "personal": lambda: rng.choice([1, 1, 2]),
        "maternity": lambda: rng.choice([1, 2, 2, 3, 4]),
        "group": lambda: rng.randint(6, 40),
        "graduation": lambda: rng.randint(1, 10),
        "lamaran": lambda: rng.randint(10, 60),
        "event": lambda: rng.randint(20, 200),
        "documentary": lambda: rng.randint(2, 20),
    }[occasion]()
    outdoor = occasion in ("lamaran", "event", "documentary")
    return {
        "occasion": occasion,
        "people": people,
        # Outdoor shoots skip the theme question; the site sends "natural".
        "style": "natural" if outdoor else rng.choice(STYLES),
        "budget_k": rng.choice([200, 300, 400, 500, 600, 750, 900, 1200, 1500, 2000, 2500, 3000]),
        "prints": rng.choice([0, 0, 1, 2, 3, 4, 5, 8]),
        "wants_mua": rng.random() < (0.8 if occasion in ("sweet17", "prewedding", "maternity") else 0.3),
    }


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--rows", type=int, default=20000)
    parser.add_argument("--noise", type=float, default=0.08)
    parser.add_argument("--seed", type=int, default=42)
    parser.add_argument("--out", type=Path, default=Path("data/seed.csv"))
    args = parser.parse_args()

    rng = random.Random(args.seed)
    args.out.parent.mkdir(parents=True, exist_ok=True)

    with args.out.open("w", newline="") as handle:
        writer = csv.DictWriter(handle, fieldnames=["occasion", "people", "style", "budget_k", "prints", "wants_mua", "package"])
        writer.writeheader()
        for _ in range(args.rows):
            row = sample(rng)
            package = label(row["occasion"], row["people"], row["budget_k"], row["prints"], row["wants_mua"])
            if rng.random() < args.noise:
                package = rng.choice(NEIGHBOURS[package])
            writer.writerow({**row, "wants_mua": int(row["wants_mua"]), "package": package})

    print(f"wrote {args.rows} rows to {args.out}")


if __name__ == "__main__":
    main()
