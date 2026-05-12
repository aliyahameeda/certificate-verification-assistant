import sys
import os
import joblib
import pandas as pd

try:
    BASE_DIR = os.path.dirname(os.path.abspath(__file__))
    model_path = os.path.join(BASE_DIR, "model.pkl")

    model = joblib.load(model_path)

    pending = float(sys.argv[1])
    avg_distance = float(sys.argv[2])
    completion_rate = float(sys.argv[3])

    input_data = pd.DataFrame([{
        'pending_tasks': pending,
        'avg_distance': avg_distance,
        'completion_rate': completion_rate
    }])

    prob = model.predict_proba(input_data)[0][1]

    print(prob)

except Exception as e:
    print("ERROR:", e)