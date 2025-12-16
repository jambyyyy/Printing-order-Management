const ORDER_ID    = window.__ORDER_ID__;
const AMOUNT      = window.__ORDER_AMOUNT__;
const RAW_CCY     = window.__ORDER_CURRENCY__ || "PHP";
const CURRENCY    = String(RAW_CCY).toUpperCase().replace(/[^A-Z]/g, "");

const AFTER_URL   = window.__AFTER_PAID_URL__;
const CANCEL_URL  = window.__CANCEL_URL__;

const resultMessage = (msg) => {
  const el = document.querySelector("#result-message");
  if (el) el.textContent = msg;
};

if (!window.paypal) {
  resultMessage("PayPal SDK failed to load. Check your client-id and network.");
  throw new Error("PayPal SDK not loaded");
}

paypal.Buttons({
  style: { layout: "vertical", color: "gold", shape: "rect", label: "paypal" },

  async createOrder(data, actions) {
    const invoiceId = `${ORDER_ID}-${Math.random().toString(36).slice(2, 8)}`;

    return actions.order.create({
      intent: "CAPTURE",
      application_context: { shipping_preference: "NO_SHIPPING" },
      purchase_units: [{
        invoice_id: invoiceId,
        custom_id: String(ORDER_ID),
        amount: { value: AMOUNT, currency_code: CURRENCY }
      }]
    });
  },

  async onApprove(data, actions) {
    try {
      const details = await actions.order.capture();

      const xhr = new XMLHttpRequest();
      xhr.open("POST", "checkout_paid.php", true);
      xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
      xhr.onload  = function(){ window.location.href = AFTER_URL; };
      xhr.onerror = function(){
        alert("Payment captured, but saving to server failed.");
        window.location.href = AFTER_URL;
      };
      xhr.send(
        "order_id=" + encodeURIComponent(ORDER_ID) +
        "&amount="   + encodeURIComponent(AMOUNT) +
        "&method=paypal"
      );
    } catch (err) {
      console.error(err);
      resultMessage("Unexpected error: " + (err?.message || "Unknown"));
    }
  },

  onCancel() {
    window.location.href = CANCEL_URL;
  },

  onError(err) {
    console.error("PayPal Buttons error:", err);
    resultMessage("PayPal error: " + (err?.message || "Unknown"));
  }
}).render("#paypal-button-container");
