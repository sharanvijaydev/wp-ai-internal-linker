# 🔗 WP AI Internal Linking Suggester

> AI-powered internal linking suggestions for WordPress. Scans your content, finds linking opportunities, detects orphan pages. Supports OpenAI, Google Gemini, Claude, OpenRouter & Ollama.

![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-blue?logo=wordpress)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-purple?logo=php)
![License](https://img.shields.io/badge/License-GPLv2-green)
![AI](https://img.shields.io/badge/AI-Multi--Provider-orange)

---

## ❌ The Problem

- Poor internal linking kills SEO rankings
- Sites with 50+ posts have orphan pages that search engines can't discover
- Manually finding linking opportunities across hundreds of posts is tedious
- Existing tools like LinkWhisper cost $77+/year

## ✅ The Solution

This free plugin uses AI to analyze your content and suggest relevant internal links — right from the WordPress post editor. It also scans your entire site to find orphan pages and dead-end content.

---

## ✨ Features

- 🤖 **AI-Powered Suggestions** — Analyzes your post and suggests relevant internal links
- 🔍 **Orphan Page Detection** — Finds pages with zero incoming internal links
- 🛑 **Dead-End Detection** — Finds pages with zero outgoing links
- ✅ **One-Click Apply** — Insert suggested links directly into your content
- 📋 **Copy HTML** — Copy link HTML to clipboard for manual insertion
- 🔌 **5 AI Providers** — OpenAI, Google Gemini, Claude, OpenRouter, Ollama
- 🆓 **Free AI Options** — Works with Gemini free tier, OpenRouter free models, and Ollama
- 📊 **Link Health Report** — Overview of your site's internal linking structure

---

## 🔌 Supported AI Providers

| Provider | Free Tier | Get API Key |
|----------|-----------|-------------|
| Google Gemini | ✅ Yes | [aistudio.google.com](https://aistudio.google.com/apikey) |
| OpenRouter | ✅ Free models | [openrouter.ai](https://openrouter.ai/keys) |
| Ollama (Local) | ✅ Fully free | [ollama.com](https://ollama.com) |
| OpenAI | ❌ Paid | [platform.openai.com](https://platform.openai.com/api-keys) |
| Anthropic Claude | ❌ Paid | [console.anthropic.com](https://console.anthropic.com) |

---

## 🚀 Installation

```bash
cd /path/to/wordpress/wp-content/plugins/
git clone https://github.com/sharanvijaydev/wp-ai-internal-linker.git
```

1. Activate in WordPress → Plugins
2. Go to **AI Linker → Settings**
3. Choose your AI provider and add API key
4. Test connection
5. Edit any post → see the **AI Internal Link Suggestions** meta box

---

## 📖 Usage

### Suggesting Links (Post Editor)
1. Open any post/page for editing
2. Scroll to **AI Internal Link Suggestions** meta box
3. Click **Analyze & Suggest Links**
4. Review suggestions — each shows anchor text, target page, and reason
5. Click **Apply Link** to insert or **Copy HTML** for manual use

### Orphan Report
1. Go to **AI Linker → Orphan Report**
2. Click **Scan Internal Links**
3. View orphan pages (no incoming links) and dead-end pages (no outgoing links)
4. Click **Edit Post** to fix each issue

---

## 📋 Changelog

### 1.0.0
- Initial release
- AI-powered link suggestions in post editor
- Orphan page detection
- Dead-end page detection
- Multi-provider AI support (5 providers)
- One-click link application

---

## 📄 License

GPL v2 or later — see [LICENSE](LICENSE)

## 👨‍💻 Author

**Sharanvijay** — [Thozhilnutpam Technologies](https://thozhilnutpamtech.com)
