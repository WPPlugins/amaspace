document.addEventListener('DOMContentLoaded', function() {
    var iframe = document.getElementById('customizer_iframe');
    if (!iframe) return;

    var productId = (window.AMA_CUSTOMIZER && window.AMA_CUSTOMIZER.productId) || null;
    var siteUrl   = (window.AMA_CUSTOMIZER && window.AMA_CUSTOMIZER.siteUrl) || null;
    var ajaxUrl   = (window.AMA_CUSTOMIZER && window.AMA_CUSTOMIZER.ajaxUrl) || null;
    
    function sendMessages() {
        if (!iframe || !iframe.contentWindow) {
            return;
        }
        try {
            iframe.contentWindow.postMessage({
                site_url: siteUrl,
                wp_product_id: productId
            }, iframe.src);
        } catch (error) {
            console.error('Error sending postMessage:', error);
        }
    }
    iframe.addEventListener('load', function() {
        console.log('Iframe load event fired');
    });
    iframe.addEventListener('error', function() {
        console.error('Iframe failed to load');
    });
    window.addEventListener('message', function(event) {
        if (event.data && event.data.type === 'created_product_id') {
            var createdProductId = event.data.value;
            if (!ajaxUrl) return;
            
            fetch(ajaxUrl, {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded"
                    },
                    body: "action=woocommerce_add_to_cart&product_id=" + encodeURIComponent(createdProductId)
                })
                .then(response => response.json())
                .then(data => {
                });
        } else if (event.data && event.data.type === 'loaded') {
            sendMessages();
        }
    });
});