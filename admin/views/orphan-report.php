<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>

<div class="wrap">
    <h1>🔗 AI Internal Linker — Link Health Report</h1>

    <div class="wail-scanner-controls">
        <button type="button" id="wail-scan-orphans" class="button button-primary button-hero">
            🔍 Scan Internal Links
        </button>
        <span id="wail-scan-status" class="wail-status-text"></span>
    </div>

    <!-- Stats -->
    <div id="wail-orphan-summary" style="display: none;">

        <div class="wail-stats-grid">
            <div class="wail-stat-card wail-stat-total">
                <span class="wail-stat-number" id="wail-total-posts">0</span>
                <span class="wail-stat-label">📄 Total Pages</span>
            </div>
            <div class="wail-stat-card wail-stat-orphan">
                <span class="wail-stat-number" id="wail-orphan-count">0</span>
                <span class="wail-stat-label">🔴 Orphan Pages</span>
            </div>
            <div class="wail-stat-card wail-stat-deadend">
                <span class="wail-stat-number" id="wail-deadend-count">0</span>
                <span class="wail-stat-label">🟡 Dead-End Pages</span>
            </div>
        </div>

        <!-- Tabs -->
        <div class="wail-tabs">
            <button type="button" class="wail-tab active" data-tab="orphans">
                🔴 Orphan Pages <span class="wail-tab-count" id="wail-tab-orphan-count">0</span>
            </button>
            <button type="button" class="wail-tab" data-tab="deadends">
                🟡 Dead-End Pages <span class="wail-tab-count" id="wail-tab-deadend-count">0</span>
            </button>
        </div>

        <p class="wail-tab-description" id="wail-orphan-desc">
            <strong>Orphan Pages</strong> have zero internal links pointing to them from other content. Search engines may have trouble discovering them.
        </p>
        <p class="wail-tab-description" id="wail-deadend-desc" style="display:none;">
            <strong>Dead-End Pages</strong> contain zero outgoing internal links. Add links to keep readers (and search engines) moving through your site.
        </p>

        <!-- Orphan Table -->
        <table class="wp-list-table widefat fixed striped" id="wail-orphan-table" style="display: none;">
            <thead>
                <tr>
                    <th>Title</th>
                    <th style="width:80px;">Incoming</th>
                    <th style="width:80px;">Outgoing</th>
                    <th style="width:120px;">Action</th>
                </tr>
            </thead>
            <tbody id="wail-orphan-body"></tbody>
        </table>

        <!-- Dead-End Table -->
        <table class="wp-list-table widefat fixed striped" id="wail-deadend-table" style="display: none;">
            <thead>
                <tr>
                    <th>Title</th>
                    <th style="width:80px;">Incoming</th>
                    <th style="width:80px;">Outgoing</th>
                    <th style="width:120px;">Action</th>
                </tr>
            </thead>
            <tbody id="wail-deadend-body"></tbody>
        </table>

        <div id="wail-all-good" style="display:none; text-align:center; padding:40px;">
            <h2>🎉 No issues found!</h2>
            <p>All your content has healthy internal linking.</p>
        </div>

    </div>
</div>