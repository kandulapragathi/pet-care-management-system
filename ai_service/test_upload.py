import requests

url = "http://127.0.0.1:5000/predict"

with open("dog.jpg", "rb") as image:
    files = {
        "image": ("dog.jpg", image, "image/jpeg")
    }

    response = requests.post(url, files=files)

print(response.status_code)
print(response.json())