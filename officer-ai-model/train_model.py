import pandas as pd
from sklearn.model_selection import train_test_split
from sklearn.ensemble import RandomForestClassifier
import joblib

# load dataset
data = pd.read_csv("dataset_extended.csv")

# Add failed_tasks column if missing (for backward compatibility)
if 'failed_tasks' not in data.columns:
    data['failed_tasks'] = 0

# features (inputs)
data['completion_rate'] = data['completed_tasks'] / (
    data['pending_tasks'] + data['completed_tasks'] + data['failed_tasks'] + 1e-6
)

X = data[['pending_tasks', 'completed_tasks', 'failed_tasks', 'avg_distance', 'completion_rate']]

# labels (output)
y = data['recommended']

# split data
X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42)

# create model
model = RandomForestClassifier(n_estimators=100, random_state=42)

# train model
model.fit(X_train, y_train)

# save model
joblib.dump(model, 'model.pkl')

print("✅ Model trained and saved as model.pkl")