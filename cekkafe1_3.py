import numpy as np

# Definisi vektor fitur untuk setiap kafe
kafe = {
    "Almamater Coffee & Eatery Solo": np.array([0.5, 0.337, 0, 0, 0, 0.00947]),
    "La Luna Coffee & Eatery": np.array([0.83, 0, 0.00369, 0.00231, 0, 0])
}

# Fungsi untuk menghitung Cosine Similarity
def cosine_similarity(vec1, vec2):
    dot_product = np.dot(vec1, vec2)  # Dot Product
    magnitude_vec1 = np.linalg.norm(vec1)  # Panjang vektor 1
    magnitude_vec2 = np.linalg.norm(vec2)  # Panjang vektor 2
    return dot_product / (magnitude_vec1 * magnitude_vec2)

# Contoh perhitungan Cosine Similarity antara dua kafe
similarity = cosine_similarity(kafe["Almamater Coffee & Eatery Solo"], kafe["La Luna Coffee & Eatery"])
print(f"Cosine Similarity antara Almamater Coffee & Eatery Solo dan La Luna Coffee & Eatery: {similarity:.3f}")
