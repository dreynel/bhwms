# BHWMS Simple Testing Checklist

Use this checklist to test the system on Hostinger (`https://...`) before your defense.  
**Before starting:** Press **Ctrl + Shift + R** on your browser (or reopen the tab on your phone) and make sure the website link starts with **`https://`**.

---

## What to Check (Step-by-Step)

### 1. Map Look, Colors, and Sitios / Zones
- [ ] Open the **Barangay Map** as Admin or BHW.
- [ ] Check if the map shows **real satellite rooftops** and labels (not just a plain grey map).
- [ ] Click the **layers button** (top-right of the map) and switch between **Satellite Hybrid** and **Street View**.
- [ ] Check if each **Sitio / Zone** can be filtered and clearly identified.
- [ ] *(Needs Barangay Data)* Confirm with BHWs that the Sitio pin spots match the real locations in Barangay Pasil.

### 2. Scheduling Dates
- [ ] Go to **Schedule Visit** or **Request Service**.
- [ ] Try picking a **past date** — check if past dates are blocked.
- [ ] Check if **available dates** for health services are clearly shown before booking.

### 3. Resident Request Status (Pending → Approved / Scheduled)
- [ ] Log in as a **Resident** and submit a new **Service Request**.
- [ ] Log in as **BHW** and schedule the visit for that request.
- [ ] Log in as **Barangay Secretary / Admin** and approve it.
- [ ] Go back to the **Resident** account and check the request status.
- [ ] **Pass if:** Status changes from **Pending** to **Scheduled / Approved** (does not stay stuck on Pending).

### 4. Automatic Dashboard Updates (Barangay Captain)
- [ ] Open the **Barangay Captain / Admin Dashboard** on one screen or tab.
- [ ] On another device or tab, log in as a **BHW** and record a new visit or update.
- [ ] Watch the Captain's dashboard **without clicking Refresh**.
- [ ] **Pass if:** The numbers and recent visits update by themselves.

### 5. Medicine Inventory *(If included in your scope)*
- [ ] Check if **Medicine Inventory** is visible in the left menu.
- [ ] Try adding a medicine item and updating its stock count.
- [ ] **Pass if:** It saves without errors and shows the updated stock.

### 6. Daily Patient Limit per Health Service
- [ ] Check a health service's **daily slot limit** (example: 5 patients per day).
- [ ] Try booking more requests than the allowed limit on the same date.
- [ ] **Pass if:** The system stops extra bookings once the daily limit is full.

### 7. Assisted Process for Residents Without Phones
- [ ] Log in as a **BHW**.
- [ ] Register a new **Household** and **Resident** without entering a phone number or resident login account.
- [ ] Submit a **Service Request** for that resident using the BHW account.
- [ ] **Pass if:** Both registration and service request can be done by the BHW for the resident.

### 8. Official BHW House-to-House Forms
- [ ] Open the **Forms** section (Maternal, Child Immunization, Household Survey).
- [ ] Compare the fields on screen with the **actual printed paper forms** used by Barangay Pasil BHWs.
- [ ] **Pass if:** All required fields from the real barangay forms are present.

### 9. Resident Data Validation & Account Verification
- [ ] Sign up as a new **Resident** and upload a **Valid ID** and **Selfie**, then complete **Email OTP**.
- [ ] Try entering wrong info (example: future birthday, duplicate resident, invalid phone number) — check if the system warns you.
- [ ] Log in as **Admin / Secretary** and check if you can view the uploaded ID/Selfie and **Approve or Reject** the account.

### 10. Security & Preventing Unauthorized Edits
- [ ] Log in as a **BHW** assigned to one Zone/Sitio.
- [ ] Check if the BHW can only see and edit residents/households in their **own assigned area**.
- [ ] Log in as **Admin** and open **Audit Logs** to check if changes are recorded.

### 11. Clear Sitios, Zones, and Assigned BHWs
- [ ] Open **Assignments** and check if all **7 Sitios/Zones** of Barangay Pasil are listed with their assigned BHWs.
- [ ] Log in as a **Resident** and check if they can see **who their assigned BHW is**.
- [ ] Click the **Active BHWs** card on the dashboard and make sure it opens properly (no "Page Not Found" error).

### 12. Real Barangay Pasil Data
- [ ] Open **Households** and **Residents**.
- [ ] Check if sample/dummy names have been replaced with **real, verified Barangay Pasil data** provided by the barangay.

### 13. Number of Households & Residents per BHW
- [ ] Open **Assignments** or **Worker Reports**.
- [ ] Check if each BHW clearly shows **how many households** and **how many residents** are assigned to them.

### 14. Maps Without Billing Account (Updated)
- [ ] Open **Barangay Map** and **Map My Residence Pin**.
- [ ] **Pass if:**
  - The top bar says **Active (No Billing Required)** (no yellow warning).
  - Satellite rooftops load cleanly with no error popup.
  - Clicking a pin and tapping **Navigate via Google Maps** opens directions on your phone.

### 15. Accurate GPS & Geolocation Pinning
- [ ] Open **Map My Residence Pin** on a phone (step outdoors for best signal).
- [ ] Tap **Detect My GPS Location** and tap **Allow** when asked.
- [ ] Wait 3–6 seconds for GPS to lock and check the **accuracy circle** on the map.
- [ ] Drag the pin onto the exact house roof and click **Save**.
- [ ] Refresh the page and confirm the pin stayed in the exact saved spot.
- [ ] Also test the GPS button when **Adding/Editing a Household** and during a **BHW Visit Check-in**.

### 16. Camera Functionality
- [ ] Open **Resident Sign Up** on a phone using **`https://`**.
- [ ] Tap the camera button for **Valid ID** and **Live Selfie** and tap **Allow**.
- [ ] Take a photo and check the preview.
- [ ] **Pass if:** The photo is clear (not black/blank) and can be submitted, and file upload also works as a backup.

---

## Quick Reminders for Students
1. **Always use `https://`** — if there is no `s`, the phone's GPS and Camera will not work.
2. **Always press `Ctrl + Shift + R`** after uploading new files so you don't test the old version.
3. **Test GPS outdoors** — concrete roofs make phone GPS drift by 20–50 meters; just drag the pin onto the exact roof on Satellite view before saving.
4. **Items needing real barangay input:** Official BHW paper forms, real Barangay Pasil resident/household list, confirmed Sitio coordinates, and whether Medicine Inventory is included in your scope.
