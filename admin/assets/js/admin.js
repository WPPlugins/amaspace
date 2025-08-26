/**
 * AMA Customizer Admin JavaScript
 */
(function($) {
    'use strict';
    
    // Initialize when the DOM is ready
    $(document).ready(function() {
        // Plugin initialization
        const AMACustomizerAdmin = {
            init: function() {
                this.bindEvents();
            },
            
            bindEvents: function() {
                // Example event binding
                $('.amaspace-customizer-admin-card form').on('submit', this.validateForm);
            },
            
            validateForm: function(e) {
                // Example validation logic
                // return false to prevent form submission
                return true;
            },
            
            ajaxRequest: function(action, data, callback) {
                // AJAX request helper
                const requestData = Object.assign({}, data, {
                    action: action,
                    nonce: amaCustomizerAdmin.nonce
                });
                
                $.ajax({
                    url: amaCustomizerAdmin.ajaxUrl,
                    type: 'POST',
                    data: requestData,
                    success: function(response) {
                        if (typeof callback === 'function') {
                            callback(response);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                    }
                });
            }
        };
        
        // Initialize the admin functionality
        AMACustomizerAdmin.init();
    });
})(jQuery); 