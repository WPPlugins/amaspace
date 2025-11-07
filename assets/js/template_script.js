document.addEventListener("DOMContentLoaded", function () {
  var iframe = document.getElementById("customizer_iframe");
  if (!iframe) return;

  var productId =
    (window.AMA_CUSTOMIZER && window.AMA_CUSTOMIZER.productId) || null;
  var currency =
    (window.AMA_CUSTOMIZER && window.AMA_CUSTOMIZER.currency) || null;
  var siteUrl =
    (window.AMA_CUSTOMIZER && window.AMA_CUSTOMIZER.siteUrl) || null;
  var ajaxUrl =
    (window.AMA_CUSTOMIZER && window.AMA_CUSTOMIZER.ajaxUrl) || null;

  function sendMessages() {
    if (!iframe || !iframe.contentWindow) {
      return;
    }
    try {
      iframe.contentWindow.postMessage(
        {
          site_url: siteUrl,
          currency: currency,
          wp_product_id: productId,
        },
        iframe.src
      );
    } catch (error) {
      console.error("Error sending postMessage:", error);
    }
  }
  iframe.addEventListener("load", function () {
    console.log("Iframe load event fired");
  });
  iframe.addEventListener("error", function () {
    console.error("Iframe failed to load");
  });
  window.addEventListener("message", function (event) {
    console.log("Received:", event);
    console.log("Received message:", event.data);
    if (event.data && event.data.type === "create_product_id") {
      var createdProductId = event.data.value;
      if (!ajaxUrl) return;

      fetch(ajaxUrl, {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body:
          "action=woocommerce_add_to_cart&product_id=" +
          encodeURIComponent(createdProductId),
      })
        .then((response) => response.json())
        .then((data) => {
          if (data && data.fragments) {
            jQuery.each(data.fragments, function (key, value) {
              jQuery(key).replaceWith(value);
            });
          }
          jQuery(document.body).trigger("added_to_cart", [
            data.fragments,
            data.cart_hash,
            null,
          ]);
        });
    } else if (event.data && event.data.type === "loaded") {
      sendMessages();
    }
  });
});
