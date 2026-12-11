import tensorflow as tf
import tensorflow_datasets as tfds

from keras import layers, models
from keras.applications import MobileNetV2
from keras.applications.mobilenet_v2 import preprocess_input

IMG_SIZE = 224
BATCH_SIZE = 32
EPOCHS = 5

print("Loading Stanford Dogs dataset...")

(train_ds, test_ds), info = tfds.load(
    "stanford_dogs",
    split=["train[:80%]", "train[80%:]"],
    as_supervised=True,
    with_info=True
)

num_classes = info.features["label"].num_classes

print("Number of breeds:", num_classes)

def prepare_image(image, label):
    image = tf.image.resize(image, (IMG_SIZE, IMG_SIZE))
    image = tf.cast(image, tf.float32)
    image = preprocess_input(image)
    return image, label

train_ds = train_ds.map(
    prepare_image,
    num_parallel_calls=tf.data.AUTOTUNE
)

test_ds = test_ds.map(
    prepare_image,
    num_parallel_calls=tf.data.AUTOTUNE
)

train_ds = train_ds.shuffle(1000).batch(BATCH_SIZE).prefetch(tf.data.AUTOTUNE)
test_ds = test_ds.batch(BATCH_SIZE).prefetch(tf.data.AUTOTUNE)

print("Dataset prepared.")

base_model = MobileNetV2(
    weights="imagenet",
    include_top=False,
    input_shape=(IMG_SIZE, IMG_SIZE, 3)
)

base_model.trainable = False

model = models.Sequential([
    base_model,
    layers.GlobalAveragePooling2D(),
    layers.Dropout(0.2),
    layers.Dense(num_classes, activation="softmax")
])

model.compile(
    optimizer="adam",
    loss="sparse_categorical_crossentropy",
    metrics=["accuracy"]
)

print("Starting training...")

history = model.fit(
    train_ds,
    validation_data=test_ds,
    epochs=EPOCHS
)

print("Training completed!")

model.save("pet_breed_model.keras")

print("Model saved as pet_breed_model.keras")