from flask import Flask, request, jsonify
from flask_cors import CORS

import os
import cv2
import numpy as np
import tensorflow_datasets as tfds
import mysql.connector

from keras.models import load_model
from keras.applications.mobilenet_v2 import preprocess_input


# --------------------------------------------------
# FLASK SETUP
# --------------------------------------------------

app = Flask(__name__)
CORS(app)


# --------------------------------------------------
# MODEL SETUP
# --------------------------------------------------

MODEL_PATH = "pet_breed_model.keras"

model = load_model(MODEL_PATH)

print("Breed model loaded successfully!")


# --------------------------------------------------
# LOAD STANFORD DOGS BREED NAMES
# --------------------------------------------------

_, info = tfds.load(
    "stanford_dogs",
    split="train",
    with_info=True,
    as_supervised=True
)

breed_names = info.features["label"].names

print("Breed names loaded successfully!")
print("Number of breeds:", len(breed_names))


# --------------------------------------------------
# MYSQL CONNECTION
# --------------------------------------------------

def get_db_connection():

    connection = mysql.connector.connect(
        host="localhost",
        user="root",
        password="",
        database="pet_care_db"
    )

    return connection


# --------------------------------------------------
# HOME
# --------------------------------------------------

@app.route("/")
def home():

    return jsonify({
        "status": "success",
        "message": "Pet Care AI Service is running!"
    })


# --------------------------------------------------
# TEST
# --------------------------------------------------

@app.route("/test")
def test():

    return jsonify({
        "status": "success",
        "message": "AI service connection is working!"
    })


# --------------------------------------------------
# PREDICT BREED
# --------------------------------------------------

@app.route("/predict", methods=["POST"])
def predict():

    # ----------------------------------------------
    # CHECK IMAGE
    # ----------------------------------------------

    if "image" not in request.files:

        return jsonify({
            "status": "error",
            "message": "No image received"
        }), 400


    image = request.files["image"]


    if image.filename == "":

        return jsonify({
            "status": "error",
            "message": "No image selected"
        }), 400


    # ----------------------------------------------
    # CHECK PET ID
    # ----------------------------------------------

    pet_id = request.form.get("pet_id")


    if not pet_id:

        return jsonify({
            "status": "error",
            "message": "Pet ID is required"
        }), 400


    # ----------------------------------------------
    # SAVE IMAGE
    # ----------------------------------------------

    upload_folder = "received_images"


    if not os.path.exists(upload_folder):

        os.makedirs(upload_folder)


    image_path = os.path.join(
        upload_folder,
        image.filename
    )


    image.save(image_path)


    # ----------------------------------------------
    # READ IMAGE USING OPENCV
    # ----------------------------------------------

    img = cv2.imread(image_path)


    if img is None:

        return jsonify({
            "status": "error",
            "message": "OpenCV could not read the image"
        }), 400


    # ----------------------------------------------
    # CONVERT BGR TO RGB
    # ----------------------------------------------

    img = cv2.cvtColor(
        img,
        cv2.COLOR_BGR2RGB
    )


    # ----------------------------------------------
    # RESIZE IMAGE
    # ----------------------------------------------

    img = cv2.resize(
        img,
        (224, 224)
    )


    # ----------------------------------------------
    # PREPARE IMAGE
    # ----------------------------------------------

    img = np.array(
        img,
        dtype=np.float32
    )


    img = preprocess_input(img)


    img = np.expand_dims(
        img,
        axis=0
    )


    # ----------------------------------------------
    # AI PREDICTION
    # ----------------------------------------------

    predictions = model.predict(
        img,
        verbose=0
    )


    # ----------------------------------------------
    # GET TOP 3 PREDICTIONS
    # ----------------------------------------------

    top_indices = np.argsort(
        predictions[0]
    )[-3:][::-1]


    results = []


    for index in top_indices:

        breed = breed_names[index]

        confidence = round(
            float(
                predictions[0][index]
            ) * 100,
            2
        )


        results.append({

            "breed": breed,

            "confidence": confidence

        })


    # ----------------------------------------------
    # BEST PREDICTION
    # ----------------------------------------------

    best_breed = breed_names[
        top_indices[0]
    ]


    # ----------------------------------------------
    # MYSQL DATABASE
    # ----------------------------------------------

    connection = None
    cursor = None


    try:

        connection = get_db_connection()

        cursor = connection.cursor()


        # ------------------------------------------
        # UPDATE LATEST BREED IN PET PROFILE
        # ------------------------------------------

        update_query = """
            UPDATE pets
            SET ai_predicted_breed = %s
            WHERE id = %s
        """


        cursor.execute(
            update_query,
            (
                best_breed,
                pet_id
            )
        )


        # ------------------------------------------
        # SAVE ALL TOP 3 PREDICTIONS
        # ------------------------------------------

        insert_query = """
            INSERT INTO ai_predictions
            (
                pet_id,
                predicted_breed,
                confidence
            )
            VALUES
            (
                %s,
                %s,
                %s
            )
        """


        for index in top_indices:

            breed = breed_names[index]

            confidence = round(
                float(
                    predictions[0][index]
                ) * 100,
                2
            )


            cursor.execute(
                insert_query,
                (
                    pet_id,
                    breed,
                    confidence
                )
            )


        # ------------------------------------------
        # SAVE CHANGES
        # ------------------------------------------

        connection.commit()

        database_status = "Prediction history saved successfully!"


    except Exception as e:

        if connection:

            connection.rollback()


        database_status = (
            "Database error: "
            + str(e)
        )


    finally:

        if cursor:

            cursor.close()


        if connection:

            connection.close()


    # ----------------------------------------------
    # RESPONSE
    # ----------------------------------------------

    return jsonify({

        "status": "success",

        "message": "Breed prediction completed!",

        "database": database_status,

        "pet_id": pet_id,

        "predicted_breed": best_breed,

        "predictions": results

    })


# --------------------------------------------------
# START FLASK
# --------------------------------------------------

if __name__ == "__main__":

    app.run(
        host="127.0.0.1",
        port=5000,
        debug=True
    )