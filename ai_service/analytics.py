import pandas as pd
import mysql.connector
import matplotlib.pyplot as plt
import os


# -----------------------------------------
# Connect to MySQL
# -----------------------------------------

connection = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",
    database="pet_care_db"
)

print("MySQL connected successfully!")


# -----------------------------------------
# Get appointment data
# -----------------------------------------

query = """
SELECT
    a.id,
    a.appointment_date,
    a.status,
    s.service_name,
    s.price
FROM appointments a
JOIN services s
    ON a.service_id = s.id
"""

df = pd.read_sql(query, connection)

connection.close()


# -----------------------------------------
# Create charts folder
# -----------------------------------------

chart_folder = "analytics_charts"

if not os.path.exists(chart_folder):
    os.makedirs(chart_folder)


# -----------------------------------------
# Chart 1: Appointment Status
# -----------------------------------------

status_counts = df["status"].value_counts()

plt.figure(figsize=(7, 5))

status_counts.plot(
    kind="bar"
)

plt.title("Appointments by Status")
plt.xlabel("Status")
plt.ylabel("Number of Appointments")

plt.tight_layout()

plt.savefig(
    os.path.join(
        chart_folder,
        "appointment_status.png"
    )
)

plt.close()


# -----------------------------------------
# Chart 2: Most Requested Services
# -----------------------------------------

service_counts = df["service_name"].value_counts()

plt.figure(figsize=(9, 5))

service_counts.plot(
    kind="bar"
)

plt.title("Most Requested Services")
plt.xlabel("Service")
plt.ylabel("Number of Appointments")

plt.xticks(rotation=45, ha="right")

plt.tight_layout()

plt.savefig(
    os.path.join(
        chart_folder,
        "service_demand.png"
    )
)

plt.close()


# -----------------------------------------
# Chart 3: Revenue by Service
# -----------------------------------------

revenue_by_service = (
    df[df["status"] != "Cancelled"]
    .groupby("service_name")["price"]
    .sum()
    .sort_values(ascending=False)
)

plt.figure(figsize=(9, 5))

revenue_by_service.plot(
    kind="bar"
)

plt.title("Revenue by Service")
plt.xlabel("Service")
plt.ylabel("Revenue (₹)")

plt.xticks(rotation=45, ha="right")

plt.tight_layout()

plt.savefig(
    os.path.join(
        chart_folder,
        "revenue_by_service.png"
    )
)

plt.close()


print("\nAnalytics charts created successfully!")

print("\nCharts saved in:")
print(
    os.path.abspath(chart_folder)
)