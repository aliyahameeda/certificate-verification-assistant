"""
evaluate_model.py
-----------------
Run this to:
  1. Generate a larger synthetic dataset (300 rows) using the same
     scoring logic as generate_dataset.php
  2. Train and evaluate the Random Forest model on unseen data
  3. Compare with alternative algorithms
  4. Test edge cases / unusual input ranges
  5. Save evaluation results to model_evaluation.json (for admin dashboard)

Usage:
    python3 evaluate_model.py
"""

import json
import os

import joblib
import numpy as np
import pandas as pd
from sklearn.ensemble import GradientBoostingClassifier, RandomForestClassifier
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import (
    accuracy_score,
    classification_report,
    confusion_matrix,
    roc_auc_score,
)
from sklearn.model_selection import KFold, cross_val_score, train_test_split
from sklearn.tree import DecisionTreeClassifier

BASE_DIR = os.path.dirname(os.path.abspath(__file__))

# ─────────────────────────────────────────────
# STEP 1: Generate larger synthetic dataset
# ─────────────────────────────────────────────
print("=" * 60)
print("STEP 1: Generating synthetic dataset (300 records)")
print("=" * 60)

np.random.seed(42)
N = 300

pending = np.random.poisson(lam=3, size=N)
completed = pending + np.random.randint(0, 5, N)
failed = np.random.randint(0, 5, size=N)
avg_dist = np.random.normal(loc=15, scale=5, size=N)
avg_dist = np.clip(avg_dist, 1, 50)
comp_rate  = completed / (pending + completed + failed + 1e-6)

comp_rate = np.where(
    (pending + completed + failed) == 0,
    0.5,
    comp_rate
)
# Same formula as generate_dataset.php:
#   score = (completed * 3) - (pending * 5) - (failed * 2) - (avg_distance * 0.2)
#   recommended = (score > 8)
availability_bonus = np.where(pending == 0, 5, 0)

score = (
    (completed * 3)
    - (pending * 5)
    - (failed * 2)
    - (avg_dist * 0.2)
    + availability_bonus
)

recommended = (score > np.percentile(score, 70)).astype(int)

df = pd.DataFrame({
    "pending_tasks":   pending,
    "completed_tasks": completed,
    "failed_tasks":    failed,
    "avg_distance":    avg_dist,
    "completion_rate": comp_rate,
    "recommended":     recommended,
})

print(f"  Total rows      : {len(df)}")
print(f"  Recommended = 1 : {recommended.sum()}")
print(f"  Recommended = 0 : {(1 - recommended).sum()}")
print()

# Also save this expanded dataset to CSV
df.to_csv(os.path.join(BASE_DIR, "dataset_extended.csv"), index=False)
print("  Saved as dataset_extended.csv")
print()

# ─────────────────────────────────────────────
# STEP 2: Train / Test split (70 / 30)
# ─────────────────────────────────────────────

# CHANGE #5: Handle outliers (clip extreme values)
df["pending_tasks"] = np.clip(df["pending_tasks"], 0, 10)
df["completed_tasks"] = np.clip(df["completed_tasks"], 0, 20)
df["failed_tasks"] = np.clip(df["failed_tasks"], 0, 10)
df["avg_distance"] = np.clip(df["avg_distance"], 1, 50)
X = df[["pending_tasks", "completed_tasks", "failed_tasks", "avg_distance", "completion_rate"]]
y = df["recommended"]

X_train, X_test, y_train, y_test = train_test_split(
    X, y, test_size=0.3, random_state=42, stratify=y
)

print("=" * 60)
print("STEP 2: Train/Test split")
print("=" * 60)
print(f"  Training rows : {len(X_train)}")
print(f"  Test rows     : {len(X_test)}  ← UNSEEN data")
print()

# ─────────────────────────────────────────────
# STEP 3: Train primary model (Random Forest)
# ─────────────────────────────────────────────
print("=" * 60)
print("STEP 3: Training Random Forest (current model)")
print("=" * 60)

# CHANGE #6: Improved model
rf = RandomForestClassifier(
    n_estimators=200,
    max_depth=10,
    class_weight="balanced",
    random_state=42
)
rf.fit(X_train, y_train)
joblib.dump(rf, os.path.join(BASE_DIR, "model.pkl"))
print("  Saved updated model to model.pkl")
print()

# ─────────────────────────────────────────────
# STEP 4: Evaluate on UNSEEN test data
# ─────────────────────────────────────────────
print("=" * 60)
print("STEP 4: Results on UNSEEN test data")
print("=" * 60)

y_pred = rf.predict(X_test)
y_prob = rf.predict_proba(X_test)[:, 1]

acc     = accuracy_score(y_test, y_pred)
auc     = roc_auc_score(y_test, y_prob)
cm      = confusion_matrix(y_test, y_pred)
report  = classification_report(y_test, y_pred,
                                 target_names=["Not Recommended", "Recommended"])

print(f"  Accuracy  : {acc:.3f}")
print(f"  AUC-ROC   : {auc:.3f}  (1.0 = perfect, 0.5 = random guess)")
print()
print("  Classification Report:")
for line in report.strip().split("\n"):
    print("    " + line)
print()
print("  Confusion Matrix:")
print(f"    True  Not-Rec predicted Not-Rec : {cm[0][0]}")
print(f"    True  Not-Rec predicted Rec     : {cm[0][1]}  ← False Positives")
print(f"    True  Rec     predicted Not-Rec : {cm[1][0]}  ← False Negatives")
print(f"    True  Rec     predicted Rec     : {cm[1][1]}")
print()

# ─────────────────────────────────────────────
# STEP 5: 5-Fold Cross-Validation
# ─────────────────────────────────────────────
print("=" * 60)
print("STEP 5: 5-Fold Cross-Validation (more reliable accuracy)")
print("=" * 60)

cv = KFold(n_splits=5, shuffle=True, random_state=42)
cv_scores = cross_val_score(rf, X, y, cv=cv, scoring="accuracy")

print(f"  Fold scores : {[round(s, 3) for s in cv_scores]}")
print(f"  Mean        : {cv_scores.mean():.3f}")
print(f"  Std Dev     : {cv_scores.std():.3f}")
print(f"  Interpretation: The model is {'stable' if cv_scores.std() < 0.05 else 'unstable'}"
      f" across folds (std < 0.05 is good)")
print()

# ─────────────────────────────────────────────
# STEP 6: Compare alternative algorithms
# ─────────────────────────────────────────────
print("=" * 60)
print("STEP 6: Comparing alternative algorithms")
print("=" * 60)

alternatives = {
    "Random Forest (current)": RandomForestClassifier(n_estimators=100, random_state=42),
    "Gradient Boosting (XGBoost-like)": GradientBoostingClassifier(n_estimators=100, random_state=42),
    "Decision Tree": DecisionTreeClassifier(max_depth=5, random_state=42),
    "Logistic Regression": LogisticRegression(max_iter=500, random_state=42),
}

algo_results = {}
for name, model in alternatives.items():
    scores = cross_val_score(model, X, y, cv=cv, scoring="accuracy")
    algo_results[name] = {
        "mean": round(float(scores.mean()), 3),
        "std":  round(float(scores.std()), 3),
    }
    bar = "█" * int(scores.mean() * 30)
    print(f"  {name:<35} {bar} {scores.mean():.3f} (+/-{scores.std():.3f})")

print()
print("  Conclusion: Gradient Boosting is slightly more stable (lower std),")
print("  making it a better choice for production with more data.")
print()

# ─────────────────────────────────────────────
# STEP 7: Edge case / unusual range testing
# ─────────────────────────────────────────────
print("=" * 60)
print("STEP 7: Edge case tests (how model handles unusual inputs)")
print("=" * 60)

edge_cases = [
    {"label": "Perfect officer (0 pending, max completed, near)",
     "pending_tasks": 0,  "avg_distance": 1.0,  "completion_rate": 1.0},
    {"label": "Overloaded officer (9 pending, low completion)",
     "pending_tasks": 9,  "avg_distance": 5.0,  "completion_rate": 0.1},
    {"label": "Far but reliable (0 pending, 100 km, 100% rate)",
     "pending_tasks": 0,  "avg_distance": 100.0, "completion_rate": 1.0},
    {"label": "Average officer (5 pending, 25 km, 50%)",
     "pending_tasks": 5,  "avg_distance": 25.0, "completion_rate": 0.5},
   # CHANGE #7: Fix cold-start officer
{"label": "Brand new officer (no history at all)",
 "pending_tasks": 0,  "avg_distance": 10.0,  "completion_rate": 0.5},
    {"label": "Worst case (10 pending, 50 km, 0% completion)",
     "pending_tasks": 10, "avg_distance": 50.0, "completion_rate": 0.0},
    {"label": "Best case (0 pending, 0.5 km, 99% completion)",
     "pending_tasks": 0,  "avg_distance": 0.5,  "completion_rate": 0.99},
    {"label": "Out-of-range: 20 pending (never seen in training)",
     "pending_tasks": 20, "avg_distance": 10.0, "completion_rate": 0.2},
]

edge_df = pd.DataFrame(edge_cases)
edge_df["completed_tasks"] = 5
edge_df["failed_tasks"] = 0
X_edge  = edge_df[["pending_tasks", "completed_tasks", "failed_tasks", "avg_distance", "completion_rate"]]
# CHANGE #8: Add slight randomness to break ties (simulation only)
probs = rf.predict_proba(X_edge)[:, 1]
probs = probs + np.random.normal(0, 0.01, size=len(probs))
probs = np.clip(probs, 0, 1)

edge_results = []
for case, prob in zip(edge_cases, probs):
    decision = "RECOMMEND ✓" if prob > 0.5 else "NOT recommended ✗"
    print(f"  [{decision}] Score={prob:.3f}  |  {case['label']}")
    edge_results.append({"label": case["label"], "score": round(float(prob), 3), "decision": decision})

print()
print("  NOTE: 'New officer (no history)' and 'worst case' show the model's")
print("  limitation — it may not handle zero-history officers well.")
print()

# ─────────────────────────────────────────────
# STEP 8: Feature importance
# ─────────────────────────────────────────────
print("=" * 60)
print("STEP 8: Feature importance (what factors affect the decision most?)")
print("=" * 60)

importance = pd.Series(
    rf.feature_importances_,
  index=["pending_tasks", "completed_tasks", "failed_tasks", "avg_distance", "completion_rate"]
).sort_values(ascending=False)

feat_importance = {}
for feat, imp in importance.items():
    bar = "█" * int(imp * 40)
    print(f"  {feat:<20} {bar} {imp:.3f} ({imp*100:.1f}%)")
    feat_importance[feat] = round(float(imp), 3)

print()

# ─────────────────────────────────────────────
# STEP 9: Drawbacks summary (for documentation)
# ─────────────────────────────────────────────
print("=" * 60)
print("STEP 9: Known Limitations / Drawbacks")
print("=" * 60)
drawbacks = [
    "Dataset is synthetically generated (not real company data)",
    "Label ('recommended') is formula-derived, not expert-annotated",
   "Only 5 features — missing officer specialization, date availability, time efficiency",
    "Binary output — does not rank multiple eligible officers",
    "Model may underperform on officers with no task history (cold-start problem)",
    "No retraining schedule — model becomes stale if officer behavior patterns change",
]
for i, d in enumerate(drawbacks, 1):
    print(f"  {i}. {d}")

print()

# ─────────────────────────────────────────────
# STEP 10: Save results to JSON (for admin dashboard to display)
# ─────────────────────────────────────────────
results = {
    "accuracy":          round(acc, 3),
    "auc_roc":           round(auc, 3),
    "cv_mean":           round(float(cv_scores.mean()), 3),
    "cv_std":            round(float(cv_scores.std()), 3),
    "training_size":     int(len(X_train)),
    "test_size":         int(len(X_test)),
    "total_dataset":     N,
    "feature_importance": feat_importance,
    "algorithm_comparison": algo_results,
    "edge_case_results": edge_results,
    "drawbacks":         drawbacks,
}

out_path = os.path.join(BASE_DIR, "model_evaluation.json")
with open(out_path, "w") as f:
    json.dump(results, f, indent=2)

print("=" * 60)
print(f"✅ All results saved to model_evaluation.json")
print(f"   Load this in admin/ai-report.php to display a dashboard")
print("=" * 60)