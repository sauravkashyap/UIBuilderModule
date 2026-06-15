<div align="center">
  <h1>✨ UI Builder for Drupal ✨</h1>
  <p><strong>A visual, low-code page builder storing data as JSON and rendering pure HTML without divitis.</strong></p>
  
  [![Drupal Version](https://img.shields.io/badge/Drupal-10%20%7C%2011-blue.svg)](https://drupal.org)
  [![License](https://img.shields.io/badge/License-GPL--2.0-green.svg)](https://opensource.org/licenses/GPL-2.0)
</div>

---

> [!NOTE]
> **Why UI Builder?**
> Most page builders create deeply nested `<div>` structures (divitis) that hurt performance and SEO. **UI Builder** is different. It provides a beautiful React-based drag-and-drop experience in the backend, but saves everything as clean, structured JSON. On the frontend, it renders pure, semantic HTML.

## 🌟 Key Features

- **🎨 Visual Drag & Drop Canvas**: Build pages instantly with real-time previews.
- **⚡ Zero Divitis**: Outputs semantic, accessibility-friendly HTML. 
- **🖼️ Bulletproof Media Management**: Integrated with Drupal's Media Library, but smartly falls back to standard file entities (supporting SVGs and custom formats without crashing).
- **💅 Centralized Base Styles**: Manage your brand colors, typography, and spacing in one place.
- **🔄 Auto-Installation**: Intelligently handles its own dependencies (`media`, `file`, `image`).

---

## 🚀 Installation Guide

> [!IMPORTANT]
> Make sure you are running **Drupal 10** or **Drupal 11**.

1. **Download & Place the Module**
   Download the `ui_page_builder_module.zip` and extract it into your Drupal installation under:
   ```text
   /web/modules/contrib/ui_page_builder
   ```

2. **Enable the Module**
   You can enable it via the Drupal Admin interface (**Extend** > search for **UI Builder**) or using Drush:
   ```bash
   drush en ui_page_builder
   ```
   > [!TIP]
   > The UI Builder will automatically detect and install its required dependencies (`media`, `file`, `image`) for you!

3. **Clear Cache (Optional but recommended)**
   ```bash
   drush cr
   ```

---

## 📖 How to Use

### 1. Adding the UI Builder Field
To use the builder on any content type (like an Article or Basic Page):
1. Go to **Structure** > **Content Types** > *[Your Content Type]* > **Manage Fields**.
2. Click **Add field**.
3. Select **UI Builder JSON** from the list of field types.
4. Give it a label (e.g., "Page Content") and save.

### 2. The Editing Experience
When you create or edit a node, you will see the full UI Builder canvas:
- **Left Sidebar**: Drag and drop components (Hero Banners, Image Grids, Text blocks) directly onto the canvas.
- **Right Sidebar**: Click on any component on the canvas to edit its properties, upload images, or tweak styles.
- **Real-time Preview**: What you see in the backend matches the layout perfectly.

### 3. Media & SVGs
The module features a robust media uploader. 
- You can upload standard images and videos—they will automatically be saved to Drupal's Media Library.
- **SVGs** are fully supported! If your Media module doesn't accept SVGs, UI Builder will intelligently bypass the restriction and save them directly as secure file entities.

### 4. Managing Global Styles
Go to **Configuration** > **UI Builder** > **Base Styles**.
Here, you can define your brand's color palette, typography settings, and global spacing. Any changes made here will instantly reflect across all UI Builder pages.

---

## 🛠 Under the Hood

> [!NOTE]
> **Data Storage**
> The builder does not save raw HTML to the database. Instead, it serializes your layout into a clean `JSON` object. This makes your data highly portable and perfect for headless (decoupled) Drupal architectures.

> [!TIP]
> **Style Injection**
> When a page is requested, the module compiles the custom component styles into a single minified CSS block and injects it into the `<head>`, ensuring no external CSS bloat affects your page load speed.

---

<div align="center">
  <i>Built for modern Drupal experiences.</i>
</div>
