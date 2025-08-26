/**
 * AMA Customizer Frontend JavaScript
 */
(function($) {
    'use strict';
    
    // Initialize when the DOM is ready
    $(document).ready(function() {
        // Plugin initialization
        const AMACustomizer = {
            init: function() {
                this.bindEvents();
            },
            
            bindEvents: function() {
                // Example: Product page customizations
                if ($('body').hasClass('single-product')) {
                    this.handleProductPage();
                }
                
                // Example: Cart page customizations
                if ($('body').hasClass('woocommerce-cart')) {
                    this.handleCartPage();
                }
            },
            
            handleProductPage: function() {
                // Handle product page specific functionality
                console.log('Product page detected');
                
                // Example: Add custom elements to the product page
                // $('.woocommerce-product-gallery').after('<div class="ama-customizer-product-info"><h3>Custom Information</h3><p>Additional product details can be displayed here.</p></div>');
            },
            
            handleCartPage: function() {
                // Handle cart page specific functionality
                console.log('Cart page detected');
            },
            
            ajaxRequest: function(action, data, callback) {
                // AJAX request helper
                const requestData = Object.assign({}, data, {
                    action: action,
                    nonce: amaCustomizer.nonce
                });
                
                $.ajax({
                    url: amaCustomizer.ajaxUrl,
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
        
        // Initialize the frontend functionality
        AMACustomizer.init();
    });
})(jQuery); 