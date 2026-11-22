# Package recommender (scikit-learn)

Booking quiz → recommended package. Trained in Python, served by Laravel without a Python runtime.

```
ml/
  features.py           # feature encoding (same order as RecommendationService::encode)
  generate_dataset.py   # starter training data from the studio's package rules + noise
  train.py              # DecisionTreeClassifier, exports models/package_recommender.json
  models/package_recommender.json   # committed; read by app/Services/RecommendationService.php
```

## Retrain

```
cd ml
python -m venv .venv && source .venv/bin/activate   # Windows: .venv\Scripts\activate
pip install -r requirements.txt
python generate_dataset.py            # or use real data, see below
python train.py --data data/seed.csv
```

Current model: 20.000 rows, 5-fold CV accuracy ≈ 91%.

## Real data

Every booking made through the quiz stores the answers in `bookings.quiz_answers`.
Once there are enough paid bookings:

```
php artisan ml:export-bookings          # writes ml/data/bookings.csv
cd ml && python train.py --data data/bookings.csv
```

Retrain also when package slugs change: the model predicts package slugs, and slugs it
predicts that no longer exist are skipped.
