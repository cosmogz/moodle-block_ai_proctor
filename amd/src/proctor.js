define([], function() {
    'use strict';

    return {
        init: function(config) {
            if (!config || typeof config.courseid === 'undefined') {
                return;
            }

            window.blockAIProctorConfig = window.blockAIProctorConfig || config;
            document.documentElement.dispatchEvent(new CustomEvent('block_ai_proctor_ready', {
                detail: config
            }));
        }
    };
});
