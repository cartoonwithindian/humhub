(function () {
    'use strict';

    var INSTAGRAM_ORIGINS = [
        'https://www.instagram.com',
        'https://instagram.com'
    ];

    function isInstagramOrigin(origin) {
        return INSTAGRAM_ORIGINS.indexOf(origin) !== -1;
    }

    function findEmbedFrame(source) {
        var frames = document.querySelectorAll('iframe.instagram-embed-frame');
        for (var i = 0; i < frames.length; i++) {
            if (frames[i].contentWindow === source) {
                return frames[i];
            }
        }
        return null;
    }

    window.addEventListener('message', function (event) {
        if (!isInstagramOrigin(event.origin) || !event.data) {
            return;
        }

        var data = event.data;
        if (typeof data === 'string') {
            try {
                data = JSON.parse(data);
            } catch (e) {
                return;
            }
        }

        if (!data || data.type !== 'MEASURE' || !data.details) {
            return;
        }

        var height = parseInt(data.details.height, 10);
        if (!isFinite(height) || height <= 0) {
            return;
        }

        // Keep the iframe height within reasonable bounds.
        height = Math.max(120, Math.min(height, 3000));

        var frame = findEmbedFrame(event.source);
        if (!frame) {
            return;
        }

        frame.style.height = height + 'px';
        var wrapper = frame.closest('.instagram-embed');
        if (wrapper) {
            wrapper.style.height = 'auto';
        }
    });
})();
