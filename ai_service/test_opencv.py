import cv2

image = cv2.imread("dog.jpg")

if image is None:
    print("Image could not be opened")
else:
    print("Image opened successfully!")
    print("Image size:", image.shape)