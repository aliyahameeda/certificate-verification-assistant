import pandas as pd
from sklearn.model_selection import train_test_split
from sklearn.ensemble import RandomForestClassifier
import joblib

# load dataset
data = pd.read_csv("dataset.csv")

# features (inputs)
data['completion_rate'] = data['completed_tasks'] / (data['pending_tasks'] + data['completed_tasks'])

X = data[['pending_tasks', 'avg_distance', 'completion_rate']]

# labels (output)
y = data['recommended']

# split data
X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2)

# create model
model = RandomForestClassifier()

# train model
model.fit(X_train, y_train)

# save model
joblib.dump(model, 'model.pkl')

print("✅ Model trained and saved as model.pkl")