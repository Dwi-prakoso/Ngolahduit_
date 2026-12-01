// Penghubung backend. Ganti API_BASE_URL saat backend tersedia.
const API_BASE_URL = '/api';
async function apiRequest(path, options = {}) {
  const response = await fetch(`${API_BASE_URL}${path}`, {
    headers: { 'Content-Type': 'application/json', ...(options.headers || {}) },
    ...options
  });
  if (!response.ok) throw new Error(`API error: ${response.status}`);
  return response.status === 204 ? null : response.json();
}
