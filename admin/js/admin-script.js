/**
 * AI Internal Linker — Admin JavaScript
 */
(function ($) {
    'use strict';

    // ==========================================
    // SETTINGS PAGE
    // ==========================================

    // Provider switching — show/hide config sections
    $('#wail-provider').on('change', function () {
        var selected = $(this).val();
        $('.wail-provider-config').hide();
        $('[data-provider="' + selected + '"]').show();
    });

    // Toggle API key visibility
    $(document).on('click', '.wail-toggle-key', function () {
        var $input = $(this).closest('td').find('.wail-api-key');
        if ($input.attr('type') === 'password') {
            $input.attr('type', 'text');
            $(this).text('🙈');
        } else {
            $input.attr('type', 'password');
            $(this).text('👁️');
        }
    });

    // Test connection
    $(document).on('click', '.wail-test-btn', function () {
        var $btn = $(this);
        var provider = $btn.data('provider');
        var $section = $btn.closest('.wail-provider-config');
        var $result = $btn.siblings('.wail-test-result');

        $btn.prop('disabled', true).text('⏳ Testing...');
        $result.text('').css('color', '');

        var data = {
            action: 'wail_test_connection',
            nonce: wail_ajax.nonce,
            provider: provider
        };

        if (provider === 'ollama') {
            data.url = $section.find('.wail-ollama-url').val();
            data.model = $section.find('.wail-ollama-model').val();
        } else {
            data.api_key = $section.find('.wail-api-key').val();
            data.model = $section.find('.wail-model').val();
        }

        $.post(wail_ajax.ajax_url, data)
            .done(function (response) {
                if (response.success) {
                    $result.text('✅ ' + response.data).css('color', '#28a745');
                } else {
                    $result.text('❌ ' + response.data).css('color', '#dc3545');
                }
            })
            .fail(function () {
                $result.text('❌ Connection error').css('color', '#dc3545');
            })
            .always(function () {
                $btn.prop('disabled', false).text('🔌 Test Connection');
            });
    });

    // Save settings
    $('#wail-save-settings').on('click', function () {
        var $btn = $(this);
        $btn.prop('disabled', true).text('⏳ Saving...');

        var data = {
            action: 'wail_save_settings',
            nonce: wail_ajax.nonce,
            ai_provider: $('#wail-provider').val(),
            max_suggestions: $('#wail-max-suggestions').val()
        };

        // Collect all provider settings
        $('.wail-provider-config').each(function () {
            var provider = $(this).data('provider');
            if (provider === 'ollama') {
                data.ollama_url = $(this).find('.wail-ollama-url').val();
                data.ollama_model = $(this).find('.wail-ollama-model').val();
            } else {
                data[provider + '_api_key'] = $(this).find('.wail-api-key').val();
                data[provider + '_model'] = $(this).find('.wail-model').val();
            }
        });

        $.post(wail_ajax.ajax_url, data)
            .done(function (response) {
                if (response.success) {
                    $('#wail-save-status').text('✅ ' + response.data).css('color', '#28a745');
                } else {
                    $('#wail-save-status').text('❌ ' + response.data).css('color', '#dc3545');
                }
            })
            .fail(function () {
                $('#wail-save-status').text('❌ Connection error').css('color', '#dc3545');
            })
            .always(function () {
                $btn.prop('disabled', false).text('💾 Save Settings');
                setTimeout(function () { $('#wail-save-status').text(''); }, 4000);
            });
    });

    // ==========================================
    // META BOX — Link Suggestions
    // ==========================================

    $('#wail-analyze-btn').on('click', function () {
        var $btn = $(this);
        var postId = $('#wail-metabox').data('post-id');

        $btn.prop('disabled', true).text('⏳ AI is analyzing your content...');
        $('#wail-analyze-status').text('This may take 10-30 seconds...');
        $('#wail-suggestions-list').hide().empty();

        $.post(wail_ajax.ajax_url, {
            action: 'wail_suggest_links',
            nonce: wail_ajax.nonce,
            post_id: postId
        })
        .done(function (response) {
            if (response.success) {
                renderSuggestions(response.data);
            } else {
                $('#wail-analyze-status').text('❌ ' + response.data).css('color', '#dc3545');
            }
        })
        .fail(function () {
            $('#wail-analyze-status').text('❌ Request failed. Try again.').css('color', '#dc3545');
        })
        .always(function () {
            $btn.prop('disabled', false).text('🤖 Analyze & Suggest Links');
        });
    });

    function renderSuggestions(data) {
        var $list = $('#wail-suggestions-list');
        $list.empty();

        if (!data.suggestions || data.suggestions.length === 0) {
            $list.html('<p style="color:#666; padding:10px;">No linking opportunities found. Your content may already be well-linked, or there are no relevant pages to link to.</p>');
            $list.show();
            $('#wail-analyze-status').text('');
            return;
        }

        $('#wail-analyze-status').text('✅ Found ' + data.suggestions.length + ' suggestions (Current links: ' + data.existing_links + ')');

        $.each(data.suggestions, function (i, s) {
            var html = '<div class="wail-suggestion-item" data-index="' + i + '">'
                + '<div class="wail-suggestion-anchor">Link: <mark>' + escapeHtml(s.anchor_text) + '</mark></div>'
                + '<div class="wail-suggestion-target">→ <a href="' + escapeHtml(s.target_url) + '" target="_blank">' + escapeHtml(s.target_title) + '</a></div>'
                + '<div class="wail-suggestion-reason">💡 ' + escapeHtml(s.reason) + '</div>'
                + '<div class="wail-suggestion-actions">'
                +   '<button type="button" class="button button-primary button-small wail-apply-link" '
                +     'data-anchor="' + escapeHtml(s.anchor_text) + '" '
                +     'data-url="' + escapeHtml(s.target_url) + '">✅ Apply Link</button>'
                +   '<button type="button" class="button button-small wail-copy-link" '
                +     'data-anchor="' + escapeHtml(s.anchor_text) + '" '
                +     'data-url="' + escapeHtml(s.target_url) + '">📋 Copy HTML</button>'
                + '</div>'
                + '</div>';
            $list.append(html);
        });

        $list.show();
    }

    // Apply link
    $(document).on('click', '.wail-apply-link', function () {
        var $btn = $(this);
        var $item = $btn.closest('.wail-suggestion-item');
        var postId = $('#wail-metabox').data('post-id');

        $btn.prop('disabled', true).text('⏳ Applying...');

        $.post(wail_ajax.ajax_url, {
            action: 'wail_apply_link',
            nonce: wail_ajax.nonce,
            post_id: postId,
            anchor_text: $btn.data('anchor'),
            target_url: $btn.data('url')
        })
        .done(function (response) {
            if (response.success) {
                $item.addClass('wail-applied');
                $item.find('.wail-suggestion-actions').html(
                    '<span class="wail-applied-text">✅ Link applied! Refresh editor to see changes.</span>'
                );
            } else {
                alert('Error: ' + response.data);
                $btn.prop('disabled', false).text('✅ Apply Link');
            }
        })
        .fail(function () {
            alert('Connection error.');
            $btn.prop('disabled', false).text('✅ Apply Link');
        });
    });

    // Copy link HTML to clipboard
    $(document).on('click', '.wail-copy-link', function () {
        var anchor = $(this).data('anchor');
        var url = $(this).data('url');
        var html = '<a href="' + url + '">' + anchor + '</a>';

        navigator.clipboard.writeText(html).then(function () {
            alert('Copied: ' + html);
        });
    });

    // ==========================================
    // ORPHAN REPORT PAGE
    // ==========================================

    $('#wail-scan-orphans').on('click', function () {
        var $btn = $(this);
        $btn.prop('disabled', true).text('⏳ Scanning all content...');
        $('#wail-scan-status').text('Parsing internal links across all pages...');

        $.post(wail_ajax.ajax_url, {
            action: 'wail_scan_orphans',
            nonce: wail_ajax.nonce
        })
        .done(function (response) {
            if (response.success) {
                renderOrphanReport(response.data);
                $('#wail-scan-status').text('Scan complete!');
            } else {
                $('#wail-scan-status').text('❌ ' + response.data);
            }
        })
        .fail(function () {
            $('#wail-scan-status').text('❌ Connection error');
        })
        .always(function () {
            $btn.prop('disabled', false).text('🔍 Scan Internal Links');
        });
    });

    function renderOrphanReport(data) {
        $('#wail-orphan-summary').show();

        // Stats
        $('#wail-total-posts').text(data.total_posts);
        $('#wail-orphan-count').text(data.orphan_count);
        $('#wail-deadend-count').text(data.dead_end_count);
        $('#wail-tab-orphan-count').text(data.orphan_count);
        $('#wail-tab-deadend-count').text(data.dead_end_count);

        if (data.orphan_count === 0 && data.dead_end_count === 0) {
            $('#wail-all-good').show();
            $('#wail-orphan-table, #wail-deadend-table').hide();
            return;
        }

        // Orphan table
        var $orphanBody = $('#wail-orphan-body').empty();
        if (data.orphans.length > 0) {
            $.each(data.orphans, function (i, item) {
                $orphanBody.append(buildReportRow(item));
            });
            $('#wail-orphan-table').show();
        }

        // Dead-end table
        var $deadendBody = $('#wail-deadend-body').empty();
        if (data.dead_ends.length > 0) {
            $.each(data.dead_ends, function (i, item) {
                $deadendBody.append(buildReportRow(item));
            });
        }

        // Show orphan tab by default
        showTab('orphans');
    }

    function buildReportRow(item) {
        return '<tr>'
            + '<td><a href="' + escapeHtml(item.edit) + '">' + escapeHtml(item.title) + '</a></td>'
            + '<td><span class="wail-badge ' + (item.incoming === 0 ? 'wail-badge-red' : 'wail-badge-green') + '">'
            +   item.incoming + '</span></td>'
            + '<td><span class="wail-badge ' + (item.outgoing === 0 ? 'wail-badge-yellow' : 'wail-badge-green') + '">'
            +   item.outgoing + '</span></td>'
            + '<td><a href="' + escapeHtml(item.edit) + '" class="button button-small">✏️ Edit Post</a></td>'
            + '</tr>';
    }

    // Tab switching
    $(document).on('click', '.wail-tab', function () {
        var tab = $(this).data('tab');
        showTab(tab);
    });

    function showTab(tab) {
        $('.wail-tab').removeClass('active');
        $('[data-tab="' + tab + '"]').addClass('active');

        if (tab === 'orphans') {
            $('#wail-orphan-table').show();
            $('#wail-deadend-table').hide();
            $('#wail-orphan-desc').show();
            $('#wail-deadend-desc').hide();
        } else {
            $('#wail-orphan-table').hide();
            $('#wail-deadend-table').show();
            $('#wail-orphan-desc').hide();
            $('#wail-deadend-desc').show();
        }
    }

    // ==========================================
    // UTILITY
    // ==========================================

    function escapeHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

})(jQuery);