(function() {
    'use strict';

    const API_URL = 'http://localhost/api/ping';

    function getCurrentDomain() {
        return window.location.hostname;
    }

    function base64Encode(str) {
        return btoa(str);
    }

    async function fetchBacklinks() {
        try {
            const domain = getCurrentDomain();
            const encodedDomain = base64Encode(domain);
            const url = `${API_URL}/${encodedDomain}`;

            const response = await fetch(url);

            if (!response.ok) {
                throw new Error('Failed to fetch backlinks');
            }

            const data = await response.json();

            if (data.success && data.backlinks && data.backlinks.length > 0) {
                renderBacklinks(data.backlinks);
            }
        } catch (error) {
            console.error('Backlink injection error:', error);
        }
    }

    function renderBacklinks(backlinks) {
        const container = document.getElementById('backlink-container') || createContainer();

        const backlinkHTML = backlinks.map(link => `
            <div class="backlink-item">
                <a href="${link.target_url}"
                   target="_blank"
                   rel="nofollow">
                    ${link.anchor_text}
                </a>
            </div>
        `).join('');

        container.innerHTML = `
            <div class="backlinks-wrapper">
                <h3>Partners</h3>
                ${backlinkHTML}
            </div>
        `;

        addStyles();
    }

    function createContainer() {
        const container = document.createElement('div');
        container.id = 'backlink-container';
        document.body.appendChild(container);
        return container;
    }

    function addStyles() {
        if (document.getElementById('backlink-styles')) return;

        const style = document.createElement('style');
        style.id = 'backlink-styles';
        style.textContent = `
            #backlink-container {
                padding: 20px;
                background-color: #f5f5f5;
                margin: 20px 0;
            }
            .backlinks-wrapper h3 {
                margin-bottom: 15px;
                font-size: 18px;
                font-weight: bold;
            }
            .backlink-item {
                margin: 10px 0;
            }
            .backlink-item a {
                color: #0066cc;
                text-decoration: none;
                font-size: 14px;
            }
            .backlink-item a:hover {
                text-decoration: underline;
            }
        `;
        document.head.appendChild(style);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', fetchBacklinks);
    } else {
        fetchBacklinks();
    }
})();
