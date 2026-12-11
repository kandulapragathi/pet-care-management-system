import tensorflow_datasets as tfds

print("Starting dataset download...")

dataset, info = tfds.load(
    "stanford_dogs",
    split="train",
    with_info=True,
    as_supervised=True,
    download=True
)

print("Dataset downloaded successfully!")
print("Number of classes:", info.features["label"].num_classes)
print("Number of images:", info.splits["train"].num_examples)