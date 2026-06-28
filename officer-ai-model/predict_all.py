import json
import os
import sys

import joblib
import pandas as pd

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
MODEL_PATH = os.path.join(BASE_DIR, "model.pkl")


def main() -> None:
    if len(sys.argv) < 2:
        print("[]")
        sys.exit(0)

    file_path = sys.argv[1]
    if not os.path.isfile(file_path):
        print("[]")
        sys.exit(0)

    try:
        model = joblib.load(MODEL_PATH)
    except Exception:
        print("[]")
        sys.exit(0)

    try:
        with open(file_path, "r", encoding="utf-8") as f:
            input_data = json.load(f)
    except (OSError, json.JSONDecodeError):
        print("[]")
        sys.exit(0)

    if not input_data:
        print("[]")
        sys.exit(0)

    df = pd.DataFrame(input_data)

    required = {"officer_id", "pending_tasks", "completed_tasks", "failed_tasks", "avg_distance"}
    if not required.issubset(set(df.columns)):
        print("[]")
        sys.exit(0)

    df["completion_rate"] = df["completed_tasks"] / (
        df["pending_tasks"] + df["completed_tasks"] + df["failed_tasks"] + 1e-6
    )

    X = df[["pending_tasks", "completed_tasks", "failed_tasks", "avg_distance", "completion_rate"]]

    try:
        probs = model.predict_proba(X)[:, 1]
    except Exception:
        print("[]")
        sys.exit(0)

    df["score"] = probs

    result = df[["officer_id", "score"]].to_dict(orient="records")
    print(json.dumps(result))


if __name__ == "__main__":
    main()