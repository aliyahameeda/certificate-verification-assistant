import csv
import random
import pandas as pd
import mysql.connector

random.seed(42)

rows = []

# ── 1. Generate 500 synthetic rows (same as before) ──────────────────────────
for _ in range(500):
    pending   = random.randint(0, 10)
    completed = random.randint(0, 15)
    failed    = random.randint(0, 8)
    avg_dist  = round(random.uniform(1, 80), 2)
    total     = pending + completed + failed

    completion_rate = completed / (total + 1e-6)
    score = (completed * 3) - (pending * 5) - (failed * 2) - (avg_dist * 0.2)
    recommended = 1 if score > 8 else 0

    rows.append([pending, completed, failed, avg_dist, round(completion_rate, 6), recommended])

# ── 2. Pull REAL officer stats from the live database ────────────────────────
live_rows = []
try:
    conn = mysql.connector.connect(
        host     = 'localhost',
        database = 'cert_verification_db',
        user     = 'root',
        password = ''
    )
    cursor = conn.cursor(dictionary=True)

    # For each officer, count their real tasks from the database
    cursor.execute("""
        SELECT
            u.id AS officer_id,
            COUNT(CASE WHEN t.status = 'assigned' THEN 1 END)   AS pending_tasks,
            COUNT(CASE WHEN t.status = 'completed' THEN 1 END)  AS completed_tasks,
            COUNT(CASE WHEN t.status = 'failed' THEN 1 END)     AS failed_tasks,
            COALESCE(AVG(tl.distance_km), 10)                   AS avg_distance
        FROM users u
        LEFT JOIN task_assignments ta ON ta.officer_id = u.id
        LEFT JOIN tasks t             ON t.id = ta.task_id
        LEFT JOIN travel_logs tl      ON tl.task_id = t.id
        WHERE u.role = 'officer'
        GROUP BY u.id
        HAVING (pending_tasks + completed_tasks + failed_tasks) > 0
    """)

    db_officers = cursor.fetchall()
    cursor.close()
    conn.close()

    for r in db_officers:
        pending   = int(r['pending_tasks'])
        completed = int(r['completed_tasks'])
        failed    = int(r['failed_tasks'])
        avg_dist  = round(float(r['avg_distance']), 2)
        total     = pending + completed + failed

        completion_rate = completed / (total + 1e-6)
        score = (completed * 3) - (pending * 5) - (failed * 2) - (avg_dist * 0.2)
        recommended = 1 if score > 8 else 0

        live_rows.append([pending, completed, failed, avg_dist, round(completion_rate, 6), recommended])

    print(f"✅ Pulled {len(live_rows)} real officer records from database")

except Exception as e:
    print(f"⚠️  Could not connect to database, skipping live data: {e}")

# ── 3. Load original dataset.csv real rows (same as before) ──────────────────
real_rows = []
try:
    real_df = pd.read_csv('dataset.csv')
    for _, r in real_df.iterrows():
        pending   = int(r['pending_tasks'])
        completed = int(r['completed_tasks'])
        failed    = 0
        avg_dist  = float(r['avg_distance'])
        total     = pending + completed + failed
        completion_rate = completed / (total + 1e-6)
        score = (completed * 3) - (pending * 5) - (failed * 2) - (avg_dist * 0.2)
        recommended = 1 if score > 8 else 0
        real_rows.append([pending, completed, failed, avg_dist, round(completion_rate, 6), recommended])
    print(f"✅ Merged {len(real_rows)} rows from dataset.csv")
except Exception as e:
    print(f"⚠️  Could not load dataset.csv: {e}")

# ── 4. Combine everything and save ───────────────────────────────────────────
all_rows = rows + real_rows + live_rows

with open('dataset_extended.csv', 'w', newline='') as f:
    writer = csv.writer(f)
    writer.writerow(['pending_tasks', 'completed_tasks', 'failed_tasks', 'avg_distance', 'completion_rate', 'recommended'])
    writer.writerows(all_rows)

print(f"✅ dataset_extended.csv generated with {len(all_rows)} rows")
print(f"   → 500 synthetic + {len(real_rows)} from dataset.csv + {len(live_rows)} live from database")