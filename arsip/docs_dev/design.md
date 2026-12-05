# DESIGN.md
# SIPANDA GEOSPATIAL INTELLIGENCE DESIGN SYSTEM
## Professional WebGIS for Rice Balance and Distribution Accessibility in Lampung Province

> **Document purpose:** define the visual, cartographic, interaction, and implementation design rules for SIPANDA. This document follows a professional GIS design-system structure and is specific to the SIPANDA product.
>
> **Version:** 1.1  
> **Status:** Design baseline for implementation  
> **Language:** English design guidance; Indonesian product labels and user-facing copy  
> **Authority:** `SRS.md` is authoritative for requirements, data definitions, calculations, database contracts, and business rules. This file governs presentation and user interaction only.

---

# 01. PRODUCT DESIGN IDENTITY

## Product Concept

Build **SIPANDA — Sistem Informasi Pangan dan Distribusi Beras Provinsi Lampung** as a professional, map-centric Geographic Information System and Spatial Decision Support System (SDSS).

SIPANDA helps users explore estimated rice availability and demand, identify estimated surplus and deficit regions, inspect distribution facilities, understand road-network accessibility, compare annual changes, and run clearly labelled consumption scenarios.

The application must feel like a commercial-grade geospatial intelligence platform designed for analysts and public-sector planning users. It must not feel like a conventional admin dashboard with a map placed inside a card.

Design direction:
- Modern geospatial intelligence.
- Map-centric analytical workspace.
- Professional public-sector / enterprise software.
- Minimalist information architecture.
- Accurate thematic cartography.
- Traceable data and transparent assumptions.
- High usability for map exploration and comparison.
- Distinctive, restrained visual identity.

**The map is the heart of the application.** The whole interface must be organised around geographic exploration, temporal comparison, spatial analysis, and decision support.

## Design Philosophy

1. Functionality over decoration.
2. Geographic visualization over generic statistics.
3. Clear information hierarchy.
4. Data provenance and uncertainty must remain visible.
5. Cartographic rules must follow measurement level and variable type.
6. Efficient interactions with predictable behaviour.
7. Professional appearance without unnecessary complexity.
8. Never make an estimate, assumption, or simulation look like verified official data.

The final result must not look like a generic AI-generated SaaS template.

## Product-Specific Principles

- The geographic study area is Lampung Province, with exactly 15 regency/municipality analysis units.
- Annual data is represented by region-period records, not hard-coded year columns in the interface.
- The baseline time series is 2021–2025. A later period may appear only after successful validation and publication; non-official 2026 demo data must be labelled `SIMULASI`.
- The main analytical narrative is rice balance and distribution accessibility, not generic agriculture monitoring.
- Results of rice balance are estimates, not actual physical stock or verified interregional trade flows.
- P4 must remain visibly pending until its scoring model is formally approved.

---

# 02. VISUAL IDENTITY

## Design Direction

Use a combination of:
- Modern cartographic interface.
- Professional enterprise software.
- Editorial but restrained typography.
- Subtle technical details.
- Neutral work surfaces.
- Meaningful spatial visualizations.
- Dense but readable data presentation.

The interface should communicate:
- Accuracy.
- Reliability.
- Intelligence.
- Clarity.
- Traceability.
- Professionalism.

Avoid excessive decoration. Use composition, typography, whitespace, and meaningful geographic visualization to create visual character.

## Brand Personality

The application should feel:
- Trustworthy.
- Precise.
- Modern.
- Technical.
- Organised.
- Efficient.
- Calm and suitable for institutional use.

## Visual Priority

1. Map and active geographic layer.
2. Current year, selected variable, legend, and data status.
3. Selected region details and analytical context.
4. Supporting charts and tables.
5. Navigation and secondary actions.

Do not let decorative KPI cards, illustrations, or promotional headings compete with the map.

---

# 03. COLOR SYSTEM

Use a sophisticated cartographic color palette. Separate **interface colors** from **thematic map colors**. UI colors must never silently redefine the meaning of map classes.

## Primary Colors

Primary Navy: `#172554`  
Deep Navy: `#0F172A`  
Secondary Navy: `#1E3A5F`  
Primary Blue: `#2563EB`  
Secondary Blue: `#3B82F6`

## Geographic Accent Colors

Teal: `#0F766E`  
Cyan: `#0891B2`  
Green: `#16A34A`  
Orange: `#EA580C`  
Red: `#DC2626`  
Violet: `#7C3AED`

These are available accent colors for interface states and nominal categories. They are not an instruction to assign arbitrary colours to every region or layer.

## Neutral Colors

Main Background: `#F8FAFC`  
Surface: `#FFFFFF`  
Secondary Surface: `#F1F5F9`  
Primary Text: `#0F172A`  
Secondary Text: `#475569`  
Muted Text: `#94A3B8`  
Border: `#E2E8F0`

## Status Colors

- `RESMI`: neutral / blue label; always show source metadata.
- `ASUMSI`: amber label with explicit explanatory text.
- `SIMULASI`: violet or blue-violet label with explicit simulation wording; never imply official status.
- `DRAFT`: neutral grey; admin-only visibility.
- `INVALID`: red for validation errors.
- `ESTIMASI`: neutral informational label attached to rice-balance outputs.
- Facility verification state: use text labels first; do not rely on colour alone.

## Cartographic Palette Rules

- **P1:** restrained grey boundary and road hierarchy; no thematic data classification.
- **P2:** categorical/nominal palette; gudang Bulog and pelabuhan must be distinct by colour and/or marker shape.
- **P3:** one hue for all proportional circles. Magnitude is communicated by circle area, not by a sequential fill ramp.
- **P4:** sequential single-hue palette from light to dark for ordinal classes, only after the scoring method is approved.
- **P5:** fixed five-class sequential blue palette, ordered from light to dark, using the exact manual thresholds in `SRS.md`.
- **P6 (optional):** sequential palette for relative productivity, classified using the specified Jenks method.

Suggested P5 ramp (light to dark): `#EFF6FF`, `#BFDBFE`, `#60A5FA`, `#2563EB`, `#1E3A8A`. Validate the final ramp against the basemap, boundary outlines, and colour-contrast needs.

## Color Rules

- Use navy for brand identity and navigation.
- Use white and neutral colours for analytical workspaces.
- Use blue for primary interactions.
- Use teal for selected geographic emphasis where appropriate.
- Use semantic colours consistently for statuses and facility types.
- Reuse map legend colours in charts and detail panels for the same variable.
- Never assign random colours to geographic datasets.
- Never use red-green as the only way to distinguish deficit and surplus.
- Never use a UI status colour as a substitute for thematic classification.
- Do not use purple-blue gradients as the default visual identity.

---

# 04. TYPOGRAPHY SYSTEM

Preferred fonts:
- Inter.
- Plus Jakarta Sans.
- Manrope.

Use one primary font family consistently. Use system sans-serif fallbacks.

## Typography Hierarchy

Page Title: 28–32px / Weight 700  
Section Title: 18–22px / Weight 600  
Subheading: 15–17px / Weight 600  
Body: 14–15px / Weight 400  
Small Text: 12–13px / Weight 400  
Map Labels: 11–13px depending on map scale.

## Typography Rules

- Prioritise readability at typical laptop screen sizes.
- Avoid excessive font weights.
- Use consistent heading hierarchy.
- Use tabular numbers for statistical values, measurements, and table columns.
- Use Indonesian number formatting in the interface (example: `2.485.452,78`).
- Display units explicitly: `ton GKG`, `ton beras`, `jiwa`, `kg/kapita/tahun`, `ton GKG/ha`, and `km`.
- Use monospace typography only for technical identifiers, codes, or coordinates where appropriate.
- Do not shrink metadata until it becomes unreadable; source and status information are part of the analytical content.

---

# 05. APPLICATION LAYOUT

## General Architecture

Use a map-centric application layout. The map must occupy the largest visual area of the primary geographic workspace.

Recommended desktop structure:
1. Top Navigation Bar.
2. Main Navigation Sidebar.
3. Map / Analysis Workspace.
4. Contextual Information Panel.
5. Floating Map Controls.
6. Optional Bottom Trend or Attribute Panel.

The dashboard may use a more structured overview layout, but it must always provide a clear path into the full map workspace.

## Top Navigation

Include:
- SIPANDA application mark and name.
- Study area label: `Provinsi Lampung`.
- Current module or workspace title.
- Global region/facility search when implemented.
- User profile and account menu for authenticated administrators.

Keep the header compact. Do not let navigation consume unnecessary vertical space.

## Main Sidebar

Recommended navigation:

**GENERAL**
- Dashboard.
- Peta Interaktif.
- Tren Tahunan.

**ANALYSIS**
- Analisis Neraca.
- Analisis Distribusi.
- Simulasi DSS.

**DATA**
- Manajemen Data (admin only).
- Daftar Data.

Only show modules that actually exist in the application and are enabled by the current user role.

## Sidebar Rules

- Group related navigation items.
- Use consistent Lucide icons as secondary cues; labels remain visible.
- Highlight the active navigation item clearly.
- Use subtle hover and focus states.
- Avoid excessive decoration and deeply nested menus.
- Support collapsible navigation on smaller screens.
- Do not display admin actions to public users.

## Page Composition Rules

- Dashboard: concise statistical overview plus a map preview and trend context.
- Peta Interaktif: map-first full workspace.
- Analisis Neraca: readable analytical table, selected-period summary, and region comparison.
- Analisis Distribusi: facility/network map with distance results.
- Simulasi DSS: input controls and side-by-side baseline versus scenario outputs.
- Manajemen Data: task-oriented import and validation workflow.
- Daftar Data: transparent catalogue of datasets, sources, units, coverage, and limitations.

---

# 06. MAP-CENTRIC WORKSPACE

This is the most important part of SIPANDA.

The map must function as the primary interactive workspace, not as a decorative image.

## Map Requirements

Use:
- Leaflet.js for map rendering.
- An OpenStreetMap-compatible tile provider for the basemap.
- SIPANDA-owned GeoJSON or other approved spatial services for thematic layers.

The map should support:
- Zoom in and zoom out.
- Pan and drag.
- Study-area extent / reset view.
- Administrative region selection.
- Marker visualization for facilities.
- Popup or contextual panel information.
- Layer visibility and selection.
- Dynamic legends.
- Geographic feature inspection.
- Fullscreen mode when appropriate.
- Time selection for P5.
- Route visualization only when route geometry is available.

Implement only interactions supported by the application's actual data and backend capabilities.

## Map Layout

### Desktop
- Give the map most of the available workspace.
- Keep map controls compact and consistently positioned.
- Use contextual side panels for layer selection, legend, and selected-region details.
- Allow secondary panels to collapse so the map can expand.
- Keep map attribution visible at all times.
- Avoid unnecessary card containers around the map.

### Mobile
- Make the map occupy the main screen area when the user is in the map module.
- Move layer and legend controls into a drawer or bottom sheet.
- Use a bottom sheet for selected-region details.
- Keep year selection accessible without covering important map content.
- Keep zoom controls reachable and touch-friendly.

## Map Appearance

- Use a clean, readable basemap.
- Preserve geographic context without letting roads and labels overpower thematic layers.
- Avoid unnecessary overlays.
- Maintain sufficient contrast between SIPANDA data and the basemap.
- Use appropriate marker sizes and outlines.
- Prevent panels and controls from covering important regions or attribution.
- Ensure layer opacity and outline styles remain legible at different zoom levels.

## Map Controls

Recommended controls:
- Zoom In / Zoom Out.
- Reset to Lampung study area.
- Layer Selector.
- Legend visibility where space is limited.
- Fullscreen.
- Scale bar.
- North indicator.
- Coordinate display where useful.
- Year selector / slider for P5.

Do not display non-functional controls. Do not show a current-location control unless the product explicitly supports and requires user geolocation.

---

# 07. OPENSTREETMAP & LEAFLET DESIGN RULES

## Technology

Mapping library: Leaflet.js  
Basemap data: OpenStreetMap through a compatible tile provider  
Thematic data: SIPANDA's own validated spatial data and API.

## Implementation Rules

- Use Leaflet for map rendering.
- Use an OpenStreetMap-compatible tile service.
- Keep tile provider configuration centralised and environment-configurable.
- Use a configurable initial map centre and zoom appropriate for Lampung Province.
- Use WGS 84 / EPSG:4326 for GeoJSON exchange with the web map.
- Use a suitable metric coordinate reference system or network engine for distance calculations.
- Ensure map containers have valid dimensions.
- Correctly invalidate map size after responsive layout or panel changes where necessary.
- Keep basemap tiles separate from analytical source data.
- Do not derive rice production, balance, or accessibility results from visual basemap tiles.

## OpenStreetMap Attribution

Always preserve the required OpenStreetMap attribution.

- Do not remove, crop, or obscure attribution.
- Follow the applicable tile provider's attribution requirements and usage policy.
- Do not assume public OpenStreetMap tile servers offer unlimited production usage.
- Select a tile provider appropriate to traffic, deployment, and usage requirements.
- Keep provider URL and attribution text configurable.

## Map Performance

- Avoid rendering excessive markers at once.
- Use marker clustering only if facility volume grows enough to justify it; the current baseline has nine facility points, so clustering may not be necessary.
- Consider viewport-based loading for larger future datasets.
- Avoid unnecessary map re-rendering when only a chart or text panel changes.
- Simplify GeoJSON geometries for web delivery without changing analytical source geometries.
- Handle tile, API, and network errors explicitly.
- Keep map interactions responsive.

---

# 08. GEOGRAPHIC LAYER MANAGEMENT

Create a dedicated layer management interface. The user must understand which analytical layer is visible, which period it represents, and what its symbols mean.

## Layer Panel

Each layer should provide:
- Layer name and map ID.
- Visibility toggle.
- Layer category.
- Legend preview.
- Active period when relevant.
- Data status when relevant.
- Source / short description.
- Optional opacity control if supported and useful.

## SIPANDA Layer Catalogue

### P1 — Lokasi Studi dan Jaringan Jalan Utama
- Administrative boundaries for 15 regencies/municipalities.
- Names of study regions.
- Main road network used as map context.
- Main rivers only if a verified and relevant source layer is available.

### P2 — Fasilitas Distribusi Beras
- Gudang Bulog.
- Pelabuhan Panjang.
- Baseline: eight Bulog warehouses and one port.
- Verification status and facility notes are attributes, not additional facility types.

### P3 — Produksi Padi Tahun 2025
- GKG production by regency/municipality.
- Proportional circles at representative points.
- This layer represents absolute totals, not relative rates.

### P4 — Kelas Ketahanan Beras
- Ordinal classes: rendah, sedang, tinggi.
- Keep disabled or explicitly pending until the scoring model is approved.
- Display model version and period after publication.

### P5 — Rasio Ketersediaan terhadap Kebutuhan
- Five-class choropleth.
- Annual period selector / slider.
- Baseline periods: 2021–2025.
- New complete periods may be added after validation and publication.

### P6 — Produktivitas Relatif Sawah (Optional)
- 2025 only.
- GKG production divided by April 2025 standing paddy-field area.
- Must be labelled `Produktivitas relatif`, not official agronomic yield.

## Layer Categories

Use only categories relevant to the available SIPANDA data:
- Administrative Boundaries.
- Transportation / Road Network.
- Rice Distribution Facilities.
- Rice Production.
- Rice Balance.
- Food Security Classification.
- Relative Paddy-Field Productivity.

Do not create unrelated categories such as population heatmap, environmental risk, or public health when those datasets are not part of the project.

## Layer Interaction

Users should be able to:
- Enable and disable supported layers.
- Understand which datasets are visible.
- Identify overlapping geographic information.
- Access layer metadata and legend.
- Change year where the layer is time-dependent.
- Distinguish baseline data from scenario overlays.

Use consistent colors and symbols. Do not use the same marker symbol for warehouse and port without a clear reason.

---

# 09. GEOGRAPHIC VISUALIZATION

Visualize spatial information according to its measurement level and analytical meaning. Do not choose a symbolisation method merely because it looks attractive.

## Supported Visualization Patterns

### Point Data
Use:
- Point markers.
- Category-specific icons or shapes.
- Marker clustering only if volume requires it.

Suitable for SIPANDA:
- Gudang Bulog.
- Pelabuhan Panjang.

### Absolute Quantitative Data
Use:
- Proportional symbols.
- Single-hue symbol fill.
- Size legend with reference values.

Suitable for SIPANDA:
- P3 production of GKG (ton), as a total value by region.

### Relative Quantitative Data
Use:
- Graduated choropleth.
- Sequential colour ramp.
- Explicit class thresholds and unit.

Suitable for SIPANDA:
- P5 rice availability-to-need ratio.
- P6 relative paddy-field productivity, if enabled.

### Ordinal Data
Use:
- Sequential value progression from light to dark.
- Choropleth by ordered class.

Suitable for SIPANDA:
- P4 rice resilience classes: rendah, sedang, tinggi, only after approval.

### Nominal Data
Use:
- Distinct hue and/or marker shape.
- Categorical legend with no implied order.

Suitable for SIPANDA:
- P2 facility type: gudang Bulog vs pelabuhan.

### Geographic Routes
Use:
- Polylines for verified network routes.
- Start and destination markers.
- Route information panel with distance and facility identity.

Suitable for SIPANDA:
- Shortest-path road-network accessibility to the nearest selected facility, after network processing is complete.

## Map-Specific Cartographic Rules

### P1 — Study Area
- Show all 15 regencies/municipalities.
- Use restrained administrative boundary outlines.
- Make the province outer boundary visually stronger than internal boundaries where available.
- Show primary / trunk / secondary roads with clear line hierarchy.
- Show region labels at suitable zoom levels without label collisions.
- P1 is an orientation map, not a thematic ranking map.

### P2 — Distribution Facilities
- Treat facility type as nominal data.
- Differentiate gudang Bulog and pelabuhan by marker shape and/or hue.
- Show the baseline nine facilities only after the final facility records are loaded.
- Verification state must be displayed as text in the detail panel.
- Gudang Ganjar Agung must be marked as `Lolos kriteria — lokasi perkiraan; belum terverifikasi`.
- Gudang Mulang Maya must carry a note that its active operational status is uncertain.
- Do not show facilities that have not passed the project's inclusion criteria as part of the main analysis layer.

### P3 — GKG Production 2025
- Production is an absolute total (`ton GKG`); use proportional circles at a representative point for each region.
- Circle **area** must correspond to the data value. Do not scale circle diameter linearly unless a documented perceptual correction is deliberately selected.
- Use one common circle fill hue with a clear outline.
- Place symbols at an approved centroid / point-on-surface representative location.
- Explain that the representative point is used for symbol placement and is not necessarily an official administrative centre.
- The legend must display reference circle sizes and values.
- Do not replace this map with a polygon choropleth of raw total production.

### P4 — Rice Resilience Class
- The output is ordinal: rendah, sedang, tinggi.
- Use a single-hue sequential choropleth from light to dark.
- The candidate scoring dimensions in the latest project report are balance, production trend, relative paddy-field productivity, and road-network accessibility.
- Keep P4 hidden or show `Metode skor menunggu penetapan` until weights, normalisation, period basis, class thresholds, and approval status are final.
- Do not invent a score, weight, normalisation, or class break to make the map look complete.
- Once approved, the legend must show class names, score ranges, model version, and analysis period.

### P5 — Availability-to-Need Ratio

Use the fixed five-class manual thresholds:

| Class | Interval | Legend label |
|---|---:|---|
| 1 | `< 1` | Defisit estimasi |
| 2 | `1 – < 1,5` | Dekat kebutuhan / surplus estimasi terbatas |
| 3 | `1,5 – < 3` | Surplus estimasi sedang |
| 4 | `3 – < 6` | Surplus estimasi tinggi |
| 5 | `≥ 6` | Surplus estimasi sangat tinggi |

Rules:
- Use a five-class sequential blue ramp from light to dark.
- Keep the threshold at `1` visually and textually explicit because it separates estimated deficit from non-deficit.
- Keep the same class breaks for every year to make temporal comparison meaningful.
- Show the selected year next to the slider, e.g. `Tahun: 2023`.
- When year changes, map colours, legend, region details, relevant summaries, and linked charts must update to the same period.
- Do not describe the ratio as physical stock or actual rice trade balance.

### P6 — Relative Paddy-Field Productivity (Optional)
- Use a five-class sequential choropleth with Natural Breaks (Jenks), as defined in the project specification.
- Use the label `Produktivitas relatif (ton GKG/ha)`.
- Add a note that the denominator is standing paddy-field area from April 2025, not harvested area.
- Do not present this indicator as official agronomic yield.

## Legend Rules

Every thematic map must have a clear and understandable legend.

Legend requirements:
- Clear map title and variable name.
- Meaningful categories / class labels.
- Consistent colours and symbol shapes.
- Units where applicable.
- Active year / period.
- Source dataset and source organisation.
- Classification method and thresholds where relevant.
- Proportional circle reference sizes for P3.
- Notes for assumptions, estimates, or simulation data.

Do not use arbitrary colours without explaining their meaning. Do not let a legend detach from the map state it describes.

---

# 10. LOCATION SEARCH & FEATURE INSPECTION

## Geographic Search

Provide a clear search interface for the actual SIPANDA data.

Supported search targets may include:
- Regency / municipality name.
- Official region code.
- Facility name.
- Facility type (gudang Bulog / pelabuhan).
- Coordinates, only if coordinate search is implemented and validated.

Do not imply that SIPANDA is a general-purpose address geocoder unless a geocoding provider is implemented and configured.

## Search Experience

- Display clear search results and result categories.
- Highlight the selected region or facility.
- Support map navigation / zoom to the selected result.
- Provide useful empty states and no-result explanations.
- Show loading indicators during API requests.
- Handle unavailable or ambiguous matches.
- Do not fabricate search suggestions or geographic names.

## Feature Information Panel

When a region is selected, show relevant information:
- Region name and official code.
- Selected year.
- Production GKG (ton).
- Estimated rice production (ton).
- Population (people).
- Per-capita rice consumption (kg/person/year) and status (`RESMI` / `ASUMSI`).
- Estimated rice need (ton).
- Estimated balance (ton).
- Availability-to-need ratio.
- Estimated deficit / non-deficit status.
- Accessibility result when available.
- Trend chart and source / limitation notes.

When a facility is selected, show:
- Facility name.
- Type.
- Regency / municipality.
- Verification status.
- Operational-status note where relevant.
- Coordinate / geometry metadata when useful.
- Evidence source or reference URL when available.

Use a structured information hierarchy. Avoid showing irrelevant or unverified attributes.

---

# 11. SPATIAL ANALYSIS INTERFACE

Provide dedicated interfaces for SIPANDA's actual analytical tasks. Do not expose generic GIS tools that are not implemented or required by the project.

## Supported SIPANDA Analysis

- Rice balance calculation per region and year.
- Production trend / index calculation (2021 = 100).
- Relative paddy-field productivity for 2025.
- Road-network distance to the nearest selected Bulog warehouse.
- Road-network distance to the selected port (Panjang).
- Weighted rice resilience score, after model approval.
- Consumption-per-capita scenario calculation.

## Analysis Interface

- Clearly identify the selected analysis.
- Group parameters by purpose.
- Provide understandable input labels and units.
- Display the active period and baseline / scenario status.
- Show validation feedback before calculation.
- Explain unavailable analysis when required data or method is not ready.
- Provide a clear way to return to baseline results.
- Connect analytical results to relevant map features.

## Accessibility Analysis Rules

- Display network distance in kilometres.
- Identify the destination facility and its type.
- Show network version/date and result status where available.
- Do not show travel time unless speed profiles and traffic assumptions are defined, implemented, and validated.
- Do not claim that a road route is operationally suitable for rice logistics unless road restrictions, vehicle profiles, and other relevant constraints are actually modelled.
- If route geometry is not available, show the computed network distance and explain that the route line is unavailable.
- Distinguish network distance from straight-line distance.
- The origin point for each region and network parameters must follow the approved analysis configuration; do not choose or change origin locations silently.

## Weighted Score Interface (P4)

- Expose configuration only to authorised method administrators.
- Show candidate criteria, weight, direction, normalisation method, class thresholds, analysis period, version, and approval status.
- Enforce the approved weight-sum and validity constraints from `SRS.md`.
- A change in weights or class thresholds creates a new model version and must not overwrite previous results.
- Until approval, present P4 as pending and do not show fabricated classes.

## Results Visualization

Use appropriate combinations of:
- Map overlays.
- Tables.
- Line charts for annual trends.
- Bar charts for region comparisons.
- Statistical summaries.
- Region detail panels.
- Baseline-versus-scenario comparison.

The map and analysis results must remain visually consistent and must describe the same period and data status.

---

# 12. DASHBOARD DESIGN

The dashboard provides an overview of the SIPANDA application. It must not replace the map workspace or become a generic KPI wall.

## Recommended Structure

1. Page heading with study area and selected period.
2. Compact overview of key rice-balance indicators.
3. A map preview or focused overview map.
4. Annual trend visualization.
5. Region comparison / status summary.
6. Clear navigation to Peta Interaktif and analytical modules.

## Recommended Indicators

Use only values actually computed by the backend and available for the selected period:
- Total GKG production (ton).
- Estimated rice production (ton).
- Estimated rice need (ton).
- Provincial availability-to-need ratio.
- Number of deficit regions.
- Number of non-deficit regions.

Do not display every indicator as a separate oversized card. Prioritise the few indicators needed to understand the selected period.

## Dashboard Rules

- Show selected period and status.
- Display units and clear labels for every metric.
- Identify rice-balance values as estimates.
- Mark assumed consumption / simulated periods clearly.
- Use actual backend data whenever available.
- Do not fabricate geographic statistics.
- Avoid decorative gauges and charts without analytical value.
- Provide a direct path to the full map and detail pages.

---

# 13. DATA MANAGEMENT

GIS data management must remain professional, traceable, and easy to understand.

## Dataset Catalogue

For each dataset, show when available:
- Dataset name.
- Source organisation.
- Source URL / evidence URL.
- Geographic coverage.
- Time coverage.
- Unit of measurement.
- Update frequency.
- Data status.
- Import / validation status.
- Known limitations.

At least the three required open datasets must be listed in `Daftar Data` with working source links. Supporting spatial datasets and digitised facilities should also be documented.

## Geographic Data Tables

Support when applicable:
- Search.
- Filtering.
- Sorting.
- Pagination.
- Data details.
- Edit actions for authorised users.
- Delete actions with confirmation.
- Export functionality where required.

## Data Status

Use these status labels consistently:

| Status | Meaning | Display rule |
|---|---|---|
| `RESMI` | Data taken from an official source as documented | Show source and period |
| `ASUMSI` | A value used as an explicit assumption | Show the assumption explanation |
| `SIMULASI` | Demo or scenario data, not official data | Keep visibly distinct from baseline |
| `DRAFT` | Incomplete or not yet published | Admin-only; do not show in public maps |
| `INVALID` | Failed validation | Show actionable error details |
| `ESTIMASI` | Derived rice-balance result, not actual stock | Attach to balance labels and outputs |

## Data Integrity Rules

- Keep official region codes as stable identifiers.
- Use 15 regency/municipality analysis units only.
- Exclude province aggregate code `1800` from region-level analysis records.
- Calculate provincial aggregates from the 15 region records.
- Do not use CSV X/Y coordinates as region geometry unless their format is independently confirmed; join thematic records to administrative polygons by region code.
- Preserve source, import batch, timestamp, and calculation parameter lineage where supported by the data model.
- Do not overwrite baseline values with scenario outputs.
- Do not use incomplete or invalid periods in public sliders or charts.

## Facility Data

The baseline facility set is nine locations:
- Eight Bulog warehouses.
- One port: Pelabuhan Panjang.

Each facility record should support type, name, administrative region, geometry, verification status, notes, and evidence reference. Do not imply the nine facilities represent every Bulog facility or every port in Lampung.

---

# 14. FORMS & DATA INPUT

Create clean and structured forms for annual dataset imports, facility metadata, and DSS scenario input.

## Annual Data Import

Potential datasets:
- Produksi padi GKG.
- Jumlah penduduk.
- Konsumsi beras per kapita.
- Luas baku sawah (2025 snapshot).

Import forms should include only fields required by the approved database schema and CSV template.

Required import context where applicable:
- Dataset type.
- Year / period.
- Source.
- Unit.
- Data status (`RESMI`, `ASUMSI`, or `SIMULASI`).
- CSV file.
- Notes or source reference.

## Validation Preview

Before publication, show:
- Number of rows received.
- Number of valid rows.
- Number of invalid rows.
- Missing region codes.
- Duplicate region-period records.
- Invalid numeric values.
- Negative values where not permitted.
- Incorrect units or headers.
- Unknown region codes.
- Whether all 15 regions are represented.
- Any excluded aggregate record such as code `1800`.

Do not publish a period while required records are incomplete or invalid.

## Consumption Scenario Form

Include:
- Selected year.
- Baseline consumption value.
- Baseline status (`RESMI` / `ASUMSI`).
- Scenario consumption input in `kg/kapita/tahun`.
- `Hitung skenario` action.
- `Kembali ke data dasar` action.

Scenario output must be labelled `SIMULASI`. It must not overwrite baseline data.

## Form Experience

- Use visible labels.
- Group related fields.
- Provide input validation and unit hints.
- Display clear error messages.
- Provide preview before destructive or publication actions.
- Confirm before delete or publish actions.
- Do not make forms unnecessarily long.
- Never expose personal data fields that are not needed by the project.

---

# 15. COMPONENT DESIGN SYSTEM

## Cards and Summary Blocks

- Use cards only for meaningful information grouping.
- Do not put every element inside a card.
- Prefer subtle borders and white surfaces.
- Use 8–12px corner radius.
- Avoid excessive shadows.
- Keep KPI summaries compact and secondary to the map.

## Buttons

Primary: blue background with clear text.  
Secondary: neutral background or outline.  
Destructive: red semantic styling.

All buttons must have:
- Default state.
- Hover state.
- Focus state.
- Disabled state.
- Loading state when applicable.

Do not render controls that do not perform a real action.

## Panels

- Use panels for layer management, legends, region detail, and analysis parameters.
- Keep information structured.
- Avoid excessive borders.
- Maintain consistent spacing.
- Make secondary panels collapsible when they reduce map space.

## Badges

Use for:
- Data status.
- Facility verification status.
- Processing status.
- Active period status.
- Pending methodology status.

Keep status text visible. Colour alone is insufficient.

## Tooltips

Use tooltips for:
- Icon-only map controls.
- Less familiar technical actions.
- Short definitions of analytical indicators.

Do not use tooltips as a replacement for important labels or data caveats.

## Recommended SIPANDA Components

| Component | Responsibility | Design rule |
|---|---|---|
| `AppHeader` | Brand and account navigation | Compact; no hero layout |
| `MainSidebar` | Main navigation | Clear grouping and active state |
| `MapWorkspace` | Primary geographic canvas | Largest area on map page |
| `LayerPanel` | P1–P6 selection | Display layer status and period |
| `MapLegend` | Symbol and class explanation | Always tied to current layer state |
| `YearSlider` | P5 period selection | Show active year as text |
| `RegionDetailPanel` | Selected region data | Show values, units, status, and sources |
| `FacilityDetailPanel` | Selected facility metadata | Show verification and notes |
| `AccessibilityPanel` | Network distance results | Distinguish route distance from straight-line distance |
| `TrendChart` | Annual changes | 2D line/bar charts with labels and units |
| `BalanceTable` | Region-year balance | Right-align numeric values |
| `ScenarioControls` | Consumption scenario input | Separate baseline and simulated result |
| `ImportValidationPanel` | CSV validation summary | Explain errors in actionable terms |
| `DataStatusLabel` | RESMI / ASUMSI / SIMULASI etc. | Consistent text and styling |

---

# 16. MICROINTERACTIONS

Provide subtle and purposeful interactions.

Examples:
- Smooth opening and closing of map panels.
- Button hover and focus feedback.
- Active layer indicators.
- Selected region highlighting.
- Selected facility highlighting.
- Loading state during year change.
- Search result feedback.
- Scenario calculation feedback.
- Import validation progress.
- Clear success and error messages.

Recommended transition duration: 150–250ms.

Avoid excessive animation. Do not animate geographic elements in ways that reduce map readability or imply movement that is not present in the data.

---

# 17. RESPONSIVE DESIGN

Support:
- Desktop.
- Laptop.
- Tablet.
- Mobile.

## Desktop

- Persistent or collapsible sidebar.
- Large map workspace.
- Contextual detail panel beside the map.
- Compact floating map controls.
- Legends and attribution remain visible.

## Tablet

- Collapsible sidebar.
- Adjustable or collapsible information panels.
- Maintain sufficient usable map area.
- Toolbar may wrap into two rows without hiding the active year.

## Mobile

- Full-screen map experience when appropriate.
- Drawer-based navigation and layer controls.
- Bottom sheet for selected region or facility details.
- Compact, touch-friendly map controls.
- Year slider must remain reachable and show its value.
- Tables may scroll horizontally; do not shrink text below readable size.
- No horizontal overflow outside intentionally scrollable data tables.

Mobile GIS must be designed as a distinct interaction experience, not merely as a scaled-down desktop.

---

# 18. ACCESSIBILITY

- Maintain sufficient text and control contrast.
- Provide visible keyboard focus.
- Use semantic HTML.
- Provide accessible form labels.
- Support keyboard navigation where possible.
- Do not communicate data status or class meaning using colour alone.
- Provide textual information for map symbols and classes.
- Make important map controls accessible by name.
- Provide a table/list alternative for users who cannot interpret the map.
- Ensure active-year and selected-layer states are understandable to assistive technology.
- Do not rely on hover-only interaction for essential information.

---

# 19. EMPTY, LOADING & ERROR STATES

Every major module must handle the following states.

## Empty State
Examples:
- No dataset is available for the selected period.
- No region matches the search.
- No active layer is selected.
- Accessibility analysis has not been calculated.
- P4 scoring method has not been approved.
- No scenario has been created.

## Loading State
Examples:
- Map layer loading.
- Dataset loading.
- Year selection update.
- Search request.
- Network accessibility result loading.
- Scenario calculation.
- CSV validation.

## Error State
Examples:
- Tile loading failure.
- Network/API failure.
- Invalid geographic geometry.
- Invalid or unknown region code.
- Missing region-period records.
- Invalid CSV structure.
- Failed spatial analysis.
- Missing route connectivity.

Provide clear and helpful messages. Never leave the user with a blank interface without explanation.

Use precise messages, for example:
- `Data untuk tahun ini belum lengkap untuk 15 kabupaten/kota.`
- `P4 belum tersedia karena metode skor masih menunggu penetapan.`
- `Kode wilayah 1800 merupakan agregat provinsi dan tidak diterima sebagai unit analisis.`
- `Jarak jaringan belum dapat dihitung karena jaringan jalan tidak terhubung ke titik asal atau fasilitas.`
- `Nilai konsumsi 2025 menggunakan angka 2024 sebagai asumsi.`

---

# 20. DESIGN CONSISTENCY

All modules must share:
- Typography system.
- UI colour palette.
- Spacing scale.
- Button styles.
- Input styles.
- Iconography.
- Navigation behaviour.
- Interaction patterns.
- Data status language.
- Number and unit formatting.

However, each module may have a different composition based on its purpose. Consistency does not mean every page must look identical.

The same indicator must use the same name, unit, status wording, and visual encoding across map, chart, table, popup, and export.

---

# 21. TECHNICAL IMPLEMENTATION RULES

## Supported Technology Baseline

Use the technology architecture already defined in `SRS.md` and the actual repository. The following is the recommended baseline, not permission to replace the project's current stack.

Frontend:
- HTML, CSS, JavaScript.
- Leaflet.js for mapping.
- Chart.js or an equivalent 2D chart library.

Backend:
- PHP / Laravel or an equivalent backend already selected for the project.
- REST API for data retrieval, validation, calculation, scenario handling, and imports.

Database:
- PostgreSQL + PostGIS as the recommended spatial database.
- Preserve the existing database architecture if implementation has already begun.

GIS Processing:
- QGIS for data inspection, digitising, geometry preparation, and network-analysis preprocessing where required.
- GeoJSON for web map interchange where appropriate.
- A suitable network-routing implementation for road-network distance calculations.

Basemap:
- OpenStreetMap-compatible tile provider with visible attribution and usage-policy compliance.

Do not introduce React, Tailwind, Inertia.js, another framework, or a new state-management library solely because it appears in a design template. Inspect the actual repository and follow the approved stack.

## Implementation Principles

Before making changes:
1. Inspect the project structure.
2. Read `SRS.md` and this `design.md`.
3. Understand existing application functionality.
4. Identify current design components and tokens.
5. Inspect current Leaflet implementation.
6. Understand existing data structures and API contracts.
7. Identify existing backend integrations and access control.

During implementation:
- Reuse existing components when appropriate.
- Maintain clean component architecture.
- Separate map logic from presentation.
- Avoid unnecessary dependencies.
- Preserve existing business logic.
- Preserve API contracts unless a requirement change is approved.
- Preserve database integrity and stable region identifiers.
- Do not replace real data with mock data.
- Do not break existing functionality.
- Keep map state, selected year, selected layer, and detail-panel state synchronised.
- Never hard-code analytical values in UI components when they must come from the API/database.
- Handle API and tile failures gracefully.

Do not rewrite the entire application unless explicitly requested.

---

# 22. ANTI-GENERIC AI DESIGN RULES

The following patterns must be avoided:
- Generic SaaS dashboard layouts with a map thumbnail.
- Excessive three-card or four-card layouts repeated on every page.
- Unnecessary gradient backgrounds.
- Random decorative shapes or glowing blobs.
- Excessive glassmorphism.
- Repetitive page compositions regardless of function.
- Oversized empty hero sections.
- Unnecessary illustrations.
- Excessive rounded components and pill-shaped controls.
- Fake geographic statistics or synthetic map layers.
- Decorative maps without working interactions.
- Non-functional buttons and controls.
- Fake AI insights or unsupported automatic recommendations.
- Arbitrary choropleth colours.
- Raw production totals represented as polygon choropleths.
- Heatmaps used only for visual impact.
- Charts with no analytical purpose.
- Animation that distracts from map reading.

Instead:
- Build around real geographic workflows.
- Give the map visual priority.
- Create contextual information panels.
- Use purposeful visual hierarchy.
- Design components according to their function.
- Use cartographic visualization meaningfully.
- Make uncertainty, assumptions, and data sources visible.
- Make the application feel like professional GIS software used for regional planning.

Do not interpret "modern" as adding more gradients, shadows, animations, or rounded cards.

Modern design means clarity, purposeful composition, accurate cartography, and excellent usability.

---

# 23. FINAL QUALITY ASSURANCE

Before completing any UI implementation, evaluate the following.

## Visual Quality

- [ ] Consistent visual identity.
- [ ] Professional and readable typography.
- [ ] Appropriate UI colour usage.
- [ ] Balanced spacing and panel density.
- [ ] Clear information hierarchy.
- [ ] No generic AI template appearance.
- [ ] Map is not reduced to a decorative card.

## Geographic Experience

- [ ] Map is the primary workspace on the map page.
- [ ] Map controls are accessible and functional.
- [ ] Layer management is understandable.
- [ ] P1–P5 use the correct measurement-level symbolisation.
- [ ] P3 uses proportional circle area for absolute production totals.
- [ ] P2 uses nominal categories for facility types.
- [ ] P4 remains pending until its model is approved.
- [ ] P5 uses the same five manual thresholds for every year.
- [ ] P5 slider updates map, legend, detail, and charts consistently.
- [ ] Geographic legends are meaningful and include units / period / source.
- [ ] Selected feature information is clear.
- [ ] Map scale and north indicator are visible where required.
- [ ] OpenStreetMap attribution is visible.
- [ ] No unsupported geographic data is fabricated.

## Data Integrity and Decision Support

- [ ] Exactly 15 analysis regions are represented.
- [ ] Region joins use official region codes.
- [ ] Province aggregate code `1800` is excluded from region analysis.
- [ ] Provincial totals are derived from the 15 analysis regions.
- [ ] Baseline, assumption, simulation, and estimate labels are correct.
- [ ] Rice-balance outputs are identified as estimates.
- [ ] 2025 consumption assumption is explicitly shown.
- [ ] Facility verification notes remain visible.
- [ ] Accessibility distances are network distances, not silently substituted straight-line distances.
- [ ] Scenario calculations do not overwrite baseline data.
- [ ] Data sources and limitations are traceable.

## User Experience

- [ ] Navigation is intuitive.
- [ ] Search is understandable and limited to supported data.
- [ ] Forms are easy to use.
- [ ] Tables are readable.
- [ ] Loading states are implemented.
- [ ] Empty and error states are communicated clearly.
- [ ] Responsive behaviour works properly.
- [ ] Map information has a table/list alternative.

## Technical Quality

- [ ] Existing functionality is preserved.
- [ ] Backend integration remains functional.
- [ ] Database structure is preserved unless an approved change exists.
- [ ] No unnecessary dependencies are added.
- [ ] No fabricated geographic information is introduced.
- [ ] Map performance is acceptable.
- [ ] API loading and failure states are handled.
- [ ] OpenStreetMap tile usage and attribution requirements are respected.

---

# FINAL DESIGN GOAL

Create a professional, distinctive, and highly functional **Spatial Decision Support System** for rice balance and distribution accessibility in Lampung Province.

The application should feel like a modern geospatial intelligence platform, not a generic admin dashboard.

The map must be the centre of the experience.

Every component must have a purpose.

Every visualization must communicate accurate information.

Every interaction must improve geographic exploration or decision support.

Every estimate, assumption, and simulation must be clearly identified.

Build a product that is visually distinctive, cartographically correct, technically maintainable, and genuinely useful for regional planning.

---

# DOCUMENT AUTHORITY & CHANGE RULES FOR AI AGENTS

1. Read `SRS.md` before implementing or changing a feature.
2. Read this file before changing layout, components, map controls, cartographic styles, or interaction patterns.
3. If this design file conflicts with `SRS.md`, follow `SRS.md` for data, calculation, requirements, and business rules; follow this file for visual and interaction guidance.
4. Do not change formulas, thresholds, region definitions, facility inclusion rules, or scoring methodology under the guise of a design improvement.
5. Do not invent data, sources, coordinates, routes, weights, class breaks, or analytical recommendations.
6. Before a substantial change, identify affected pages, components, API contracts, and database entities.
7. Preserve existing working behaviour unless the user explicitly approves a change.
8. After changes, test layer switching, year switching, region selection, facility details, legends, scenario mode, import validation, responsive layouts, and error states as relevant.
9. Update this file when the approved visual system or interaction design changes.
10. Update `SRS.md` as well when a change affects requirements, business logic, data schema, API contracts, or acceptance criteria.

## Change Log

| Version | Date | Description |
|---|---|---|
| 1.0 | 2026-12-02 | Initial SIPANDA-specific design guidance. |
| 1.1 | 2026-12-02 | Restructured to follow the supplied Geospatial Intelligence Design System template; expanded map-centric, cartographic, layer, interaction, responsiveness, and AI-agent implementation rules while preserving SRS domain constraints. |

## Project References

- `SRS.md` — authoritative requirements, business rules, data definitions, API proposal, database design, and acceptance criteria.
- `point_laporan.md` — final project facts, values, methods, and limitations supplied by the project team.
- `Pasted markdown(1).md` — original task requirements and initial project outline; prefer reconciled final decisions in `SRS.md` when differences exist.
- `srs_assets/` — context, architecture, and ERD diagrams referenced by the SRS.
