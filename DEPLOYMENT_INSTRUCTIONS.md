# DEPLOYMENT INSTRUCTIONS - Hostinger Apache Shared Hosting

## ✅ FILES ARE READY IN `deploy/` FOLDER

## STEP-BY-STEP UPLOAD INSTRUCTIONS:

### Option A: Using Hostinger File Manager (Easiest)

1. **Login to Hostinger Control Panel**
   - Go to: hpanel.hostinger.com
   - Navigate to File Manager

2. **Go to public_html/**
   - Open the `public_html` directory
   - **DELETE** the old `dist/` folder if it exists

3. **Upload Files**
   - Click "Upload Files" button
   - Select **ALL files and folders** from your local `deploy/` folder:
     ```
     ✓ .htaccess (CRITICAL - must be included!)
     ✓ index.html
     ✓ assets/ (entire folder)
     ✓ api/ (entire folder)
     ✓ uploads/ (entire folder)
     ✓ pdfs/ (entire folder)
     ✓ data/ (entire folder)
     ✓ All image files
     ✓ manifest.json, robots.txt, sitemap.xml, etc.
     ```
   - Upload and **overwrite** if asked

4. **Final Structure Check**
   Your `public_html/` should now look like:
   ```
   public_html/
     ├─ .htaccess          ← MUST be at root level!
     ├─ index.html         ← MUST be at root level!
     ├─ assets/
     │   ├─ index.[hash].js
     │   ├─ index.[hash].css
     │   └─ [images]
     ├─ api/
     ├─ uploads/
     ├─ pdfs/
     ├─ data/
     ├─ manifest.json
     ├─ robots.txt
     ├─ sitemap.xml
     └─ [other files]
   ```

5. **Clear Browser Cache**
   - Press `Ctrl+Shift+R` (Windows) or `Cmd+Shift+R` (Mac)
   - Or open in Incognito/Private mode

6. **Test Your Site**
   - Visit: https://darksalmon-shark-671849.hostingersite.com
   - Should load immediately with no white screen
   - Check browser console (F12) - should have no errors

---

### Option B: Using FTP/SFTP (FileZilla)

1. **Connect via FTP**
   - Get credentials from Hostinger panel
   - Connect to your site

2. **Navigate to public_html/**

3. **Delete old dist/ folder** (if exists)

4. **Upload contents of local deploy/ folder**
   - Select ALL files in `F:\rams_coding_2\mixed_with_audit_smp\deploy\`
   - Drag to remote `public_html/` directory
   - Overwrite when prompted

5. **Verify .htaccess uploaded**
   - Check if `.htaccess` file exists in `public_html/`
   - If not visible, enable "Show hidden files" in FileZilla

---

## 🔍 VERIFICATION CHECKLIST:

After upload, verify these files exist at root level of public_html/:

- [ ] `.htaccess` exists in `public_html/` (not in subdirectory!)
- [ ] `index.html` exists in `public_html/` (not in subdirectory!)
- [ ] `assets/` folder exists in `public_html/`
- [ ] NO `dist/` folder exists anymore
- [ ] Site loads without white screen
- [ ] No MIME type errors in browser console

---

## 🚨 COMMON MISTAKES TO AVOID:

❌ **WRONG**: Uploading the `deploy` folder itself
   ```
   public_html/
     └─ deploy/          ← WRONG!
         ├─ index.html
         └─ assets/
   ```

✅ **CORRECT**: Uploading CONTENTS of deploy folder
   ```
   public_html/
     ├─ .htaccess        ← CORRECT!
     ├─ index.html       ← CORRECT!
     └─ assets/          ← CORRECT!
   ```

---

## 📝 NOTES:

- The `.htaccess` file contains MIME type fixes for JavaScript modules
- Without it at root level, you'll get "text/plain" MIME errors
- The `deploy/` folder is already configured for direct root-level deployment
- All files have correct hash-based names for cache busting

---

## ⚡ QUICK FIX IF STILL WHITE SCREEN:

1. Verify `.htaccess` is at `public_html/.htaccess`
2. Verify `index.html` is at `public_html/index.html`
3. Hard refresh browser: `Ctrl+Shift+R`
4. Check browser console for specific errors

---

**DEPLOYMENT FOLDER LOCATION:**
`F:\rams_coding_2\mixed_with_audit_smp\deploy\`

**UPLOAD TO:**
`public_html/` (root level, NOT into a subdirectory!)
