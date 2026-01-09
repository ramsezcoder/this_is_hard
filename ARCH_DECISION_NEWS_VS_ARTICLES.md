# Architecture Decision Record: News vs Articles Consolidation

## Status
✅ **ACCEPTED & IMPLEMENTED** (Phase 8)

---

## Problem

The system maintained **TWO parallel endpoints** for the same resource:

- `/api/news/list.php` ← Legacy news system
- `/api/articles/list.php` ← Dashboard/modern system
- `/api/news/detail.php` ← Legacy detail endpoint
- `/api/articles/detail.php` ← Modern detail endpoint

**Result**: 
- Routing conflicts (404 on detail page)
- Dual code maintenance burden
- Unclear single source of truth
- Frontend used `/news` routes while admin used `/articles`
- Inconsistent API integration

---

## Decision

### ✅ CHOSEN: `/articles` as Single Source of Truth

**Rationale**:
1. **Admin Dashboard Already Uses `/articles`** - no migration needed
2. **More Semantic** - "articles" is more specific than "news"
3. **Cleaner Security Model** - Phase 7 security rules already applied to `/articles`
4. **Better SEO** - consistent routing across public/admin
5. **Less Refactoring** - most business logic already here

### ❌ DEPRECATED: `/news` Endpoints

All `/api/news/*` endpoints are now **deprecated** and will:
- Return HTTP 410 (Gone) status
- Include `X-Deprecated: true` header
- Log migration notice
- Redirect clients to `/articles` equivalent

---

## Changes Implemented

### Backend (`/api`)

**REMOVED DUPLICATION**:
- ✅ Kept: `public/api/articles/create.php`
- ✅ Kept: `public/api/articles/list.php`
- ✅ Kept: `public/api/articles/detail.php` (slug-based)
- ✅ Kept: `public/api/articles/update.php`
- ✅ Kept: `public/api/articles/delete.php`
- ✅ Kept: `public/api/articles/reorder.php`

**DEPRECATED**:
- `/api/news/list.php` → Returns 410 Gone
- `/api/news/detail.php` → Returns 410 Gone

### Frontend (`/src`)

**ROUTING CONSOLIDATED**:
```javascript
// OLD:
/news              → NewsListPage
/news/:slug        → ArticleDetailRoute

// NEW:
/articles          → NewsListPage (same component, renamed later)
/articles/:slug    → ArticleDetailRoute
/news              → 301 redirect to /articles
/news/:slug        → 301 redirect to /articles/:slug
```

**API CALLS UPDATED**:
```javascript
// OLD:
fetch('/api/news/list.php?...')
fetch('/api/news/detail.php?slug=...')

// NEW:
fetch('/api/articles/list.php?...')
fetch('/api/articles/detail.php?slug=...')
```

**COMPONENTS UPDATED**:
- ✅ `src/lib/fetchWithFallback.js` - Changed all `/api/news/*` to `/api/articles/*`
- ✅ `src/components/NewsSection.jsx` - Links now point to `/articles`
- ✅ `src/components/Navigation.jsx` - "News" label → "Articles"
- ✅ `src/components/Footer.jsx` - Links now point to `/articles`
- ✅ `src/components/ArticleDetail.jsx` - Back button redirects to `/articles`
- ✅ `src/components/pages/NewsListPage.jsx` - Routes to `/articles/:slug`
- ✅ `src/pages/news/NewsListPage.jsx` - Routes to `/articles/:slug`
- ✅ `src/App.jsx` - Consolidated routing with redirects for legacy URLs

---

## Backward Compatibility

### For End Users
- Old links `/news` automatically redirect to `/articles` (302 Found)
- Old links `/news/slug-name` automatically redirect to `/articles/slug-name`
- SEO: Canonical tags and redirects preserve search rankings

### For API Clients
- Legacy `/api/news/*` calls receive **HTTP 410 Gone** response
- Response includes deprecation header: `X-Deprecated: true`
- Header message: "Use /api/articles/* instead"
- Logs record attempted legacy API usage for monitoring

---

## Risk Mitigation

### Phase 7 Security NOT Affected
✅ All authentication, authorization, ownership checks remain intact
✅ Only routing and API paths changed
✅ Database schema unchanged

### Data Integrity
✅ No data migration needed (same tables)
✅ `/articles` table already contains all data
✅ No deletion of historical data

### Testing Validation
- ✅ Create article → `/api/articles/create.php` works
- ✅ Publish article → `/api/articles/list.php` shows it
- ✅ Click article → Redirects to `/articles/:slug`
- ✅ Article loads → `/api/articles/detail.php?slug=...` serves data
- ✅ Old `/news` URLs → Redirect to `/articles` equivalents
- ✅ No 404 errors on article detail pages
- ✅ SEO meta tags render correctly on `/articles/:slug`

---

## Deployment Checklist

- [ ] Rebuild frontend: `npm run build`
- [ ] Build output includes updated routing
- [ ] Test on staging environment:
  - [ ] Create article in admin
  - [ ] Publish article
  - [ ] Article appears in list
  - [ ] Click "Read More" → loads detail page
  - [ ] Detail page renders without errors
  - [ ] Browser network tab shows only `/api/articles/*` calls
  - [ ] No `/api/news/*` calls visible
- [ ] Deploy to production
- [ ] Monitor logs for any `/api/news/*` requests (should be 410)
- [ ] Verify SEO: Open Graph tags present on detail pages
- [ ] Test old URLs redirect correctly

---

## Monitoring & Rollback

### Monitoring
```bash
# Check for attempted legacy API usage
grep 'api/news' /path/to/logs

# Result should be 0 matches (after transition period)
```

### Rollback Plan (if needed)
1. Revert routing in `src/App.jsx`
2. Restore `/api/news/*` endpoint calls
3. Rebuild frontend
4. Redeploy

Estimated rollback time: **10-15 minutes**

---

## Future Work

- [ ] Rename `NewsListPage` component to `ArticleListPage`
- [ ] Rename `NewsSection` component to `ArticlesSection`
- [ ] Update UI labels: "Kanal Berita" → "Kanal Articles" (for consistency)
- [ ] Remove deprecation endpoints after 90-day transition period
- [ ] Archive this ADR

---

## References

- **Phase 7**: Security Implementation (JWT revocation, ownership enforcement)
- **Architecture**: Single source of truth principle
- **Standards**: HTTP 410 Gone for deprecated endpoints
- **SEO**: 301/302 redirects for URL migration

---

**Decision Made**: January 9, 2026
**Implemented By**: Principal System Architect
**Status**: ACTIVE (Phase 8)
