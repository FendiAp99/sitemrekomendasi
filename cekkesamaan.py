import math

def cosine_similarity(vec1, vec2):
    # Hitung dot product
    dot_product = sum(a * b for a, b in zip(vec1, vec2))
    
    # Hitung magnitudo masing-masing vektor
    magnitude_vec1 = math.sqrt(sum(a ** 2 for a in vec1))
    magnitude_vec2 = math.sqrt(sum(b ** 2 for b in vec2))
    
    # Hindari pembagian dengan nol
    if magnitude_vec1 == 0 or magnitude_vec2 == 0:
        return 0.0

    # Hitung dan kembalikan cosine similarity
    return dot_product / (magnitude_vec1 * magnitude_vec2)

# Vektor preferensi pengguna
user_vector = [1.6, 2, 1, 0, 0, 0, 3, 0.09, 1, 1, 1, 1]

# Vektor kafe
almamater_vector = [1.84, 2, 1, 0, 0, 0, 3, 1.0692, 1, 1, 1, 1]
coldbrew_vector = [1.84, 2, 1, 0, 0, 0, 3, 0.3906, 1, 1, 1, 1]
eastside_vector = [1.88, 2, 1, 0, 0, 0, 3, 0.5268, 1, 1, 1, 1]

# Hitung cosine similarity untuk masing-masing kafe
similarity_almamater = cosine_similarity(user_vector, almamater_vector)
similarity_coldbrew = cosine_similarity(user_vector, coldbrew_vector)
similarity_eastside = cosine_similarity(user_vector, eastside_vector)

# Tampilkan hasilnya
print("Cosine Similarity dengan Almamater Coffee:", round(similarity_almamater, 4))
print("Cosine Similarity dengan Cold ‘n Brew UNS:", round(similarity_coldbrew, 4))
print("Cosine Similarity dengan East Side Coffee:", round(similarity_eastside, 4))
