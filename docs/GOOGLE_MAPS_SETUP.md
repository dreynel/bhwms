# Google Maps API Setup & GPS Accuracy Guide (BHWMS)

This guide explains how to configure a real **Google Maps JavaScript API** key for the Barangay Health Worker Information Management System (BHWMS) and how to achieve accurate household and field check-in geolocation in **Barangay Pasil, New Lucena, Iloilo**.

---

## 1. Prerequisites

- A Google account with access to [Google Cloud Console](https://console.cloud.google.com/)
- A billing account linked to your Google Cloud project (required by Google Maps Platform; Google provides monthly free-tier usage credits for Maps JavaScript API)
- HTTPS enabled on your production server (e.g., Hostinger SSL) so mobile browsers allow high-accuracy GPS (`navigator.geolocation`)

---

## 2. Create a Google Cloud Project & Enable APIs

1. Open [Google Cloud Console](https://console.cloud.google.com/) and sign in.
2. Click the project selector at the top left and choose **New Project** (e.g., `BHWMS-Barangay-Pasil`).
3. Make sure your new project is selected, then open **Billing** from the left menu and link a billing account.
4. Go to **APIs & Services → Library** and enable:
   - **Maps JavaScript API** *(Required — renders interactive Satellite/Hybrid/Road maps)*
   - **Places API** *(Recommended — loaded by `libraries=places` in `map/my_location.php` for landmark search)*
   - **Geocoding API** *(Optional — needed only if you add address-to-coordinate or reverse-geocoding lookups)*

---

## 3. Generate & Restrict Your API Key

1. Go to **APIs & Services → Credentials**.
2. Click **+ Create Credentials → API key**.
3. Copy the generated key (starts with `AIza...`), then click **Edit API key** (or the key name) to restrict it immediately.
4. Under **Set an application restriction**, select **Websites** and add your allowed referrers:
   - For local XAMPP testing:
     - `http://localhost/*`
     - `http://127.0.0.1/*`
   - For production (Hostinger / live domain):
     - `https://yourdomain.com/*`
     - `https://*.yourdomain.com/*`
5. Under **API restrictions**, select **Restrict key** and check only:
   - `Maps JavaScript API`
   - `Places API`
   - *(and `Geocoding API` if enabled)*
6. Click **Save**. Changes take 1–5 minutes to propagate.

---

## 4. Configure the API Key in BHWMS

Open `config/database.php` and locate line 26:

```php
// Google Maps JavaScript API Configuration (Replace placeholder with your Google Cloud Console Maps API Key)
define('GOOGLE_MAPS_API_KEY', getenv('GOOGLE_MAPS_API_KEY') ?: 'YOUR_GOOGLE_MAPS_API_KEY_HERE');
```

Choose **one** of these two options:

### Option A: Direct Configuration (XAMPP / Shared Hosting)
Replace `'YOUR_GOOGLE_MAPS_API_KEY_HERE'` with your actual key:

```php
define('GOOGLE_MAPS_API_KEY', getenv('GOOGLE_MAPS_API_KEY') ?: 'AIzaSyYourActualGoogleMapsKeyHere');
```

### Option B: Environment Variable (Recommended for Production / Git)
Keep the placeholder in `config/database.php` and set `GOOGLE_MAPS_API_KEY` in your server environment (or Apache `.htaccess` on Hostinger if `SetEnv` is enabled):

```apache
SetEnv GOOGLE_MAPS_API_KEY "AIzaSyYourActualGoogleMapsKeyHere"
```

> **Security Reminder:** Never commit a live, unrestricted API key to a public GitHub repository. Always keep Website (HTTP referrer) and API restrictions enabled in Google Cloud Console.

---

## 5. Verify the Integration

1. Open `map/my_location.php` in your browser.
2. Confirm the status strip at the top shows **Production Key Configured** (green badge) instead of **Placeholder Active**.
3. Confirm the map header badge shows **Google Maps Engine Active** and loads Google **Hybrid (Satellite + Labels)** imagery.
4. Click **Detect My GPS Location** and verify the pin moves to your location and updates `LAT` / `LON`.

> **Current Codebase Note:**
> - `map/my_location.php` already supports Google Maps JS API with automatic Leaflet/OpenStreetMap fallback if the key is missing or fails auth.
> - `map/index.php` (Admin/BHW Barangay Map) currently renders Leaflet/OpenStreetMap only and will need to be updated to load Google Maps JS API as well so both map views use Google Maps consistently.

---

## 6. Best Practices for Accurate Geolocation in Barangay Pasil

To ensure accurate household and visit-check-in coordinates:

1. **Use HTTPS in Production (Mandatory for Mobile GPS):**
   - Modern mobile browsers (Chrome on Android, Safari on iOS) block `navigator.geolocation` on insecure `http://` URLs (only `localhost` is exempt). Always access BHWMS via `https://` in the field.
2. **Use Google Maps `HYBRID` View (Satellite + Street/Landmark Labels):**
   - Rural barangays and sitios often have sparse street-map data on OpenStreetMap. Google Maps Hybrid view lets BHWs and residents see actual rooftops, roads, and landmarks and drag the marker directly onto the exact house.
3. **Capture GPS Outdoors with High Accuracy:**
   - Capture coordinates outside the house (front yard/gate) rather than indoors where concrete/metal roofs degrade GPS accuracy from ±5m to ±50m+.
   - Always check the reported accuracy badge (`±X meters`) and drag the pin manually on the satellite imagery if accuracy is worse than 20 meters.
4. **Avoid Silent Default Fallback Coordinates:**
   - If GPS permission is denied or times out, do **not** save default barangay-center coordinates (`10.8875, 122.6108`) as a household's actual location—have the BHW/resident manually pin the rooftop on Satellite view instead.
5. **Calibrate Official Sitio & Health Station Coordinates:**
   - Stand at the **Barangay Pasil Health Station** and each of the **7 Sitios** (Sitio Turil, Ubos, Takas, Bangga, Kakugnan, Kigyan, Kanyugan) with a smartphone on HTTPS, record the verified GPS coordinates, and update the reference centerpoints in the system.

---

## 7. Common Google Maps Errors & Fixes

| Browser Console Error | Cause | Fix |
| :--- | :--- | :--- |
| `BillingNotEnabledMapError` | Billing is not linked to the Google Cloud project | Link a billing account in Google Cloud Console → Billing |
| `ApiNotActivatedMapError` | Maps JavaScript API is not enabled | Enable **Maps JavaScript API** under APIs & Services → Library |
| `RefererNotAllowedMapError` | Current URL is not in the key's Website restrictions | Add `http://localhost/*` or `https://yourdomain.com/*` under Credentials → API Key → Website restrictions |
| `InvalidKeyMapError` | Typo or placeholder key still active | Check `GOOGLE_MAPS_API_KEY` in `config/database.php` |
| `GeolocationPositionError: Only secure origins are allowed` | Accessing site via `http://` on a phone/LAN IP | Use `https://` (Hostinger SSL) or `http://localhost` |
