import express from "express";
import "dotenv/config";
import cors from "cors";
import bodyParser from "body-parser";
import {
  ApiError,
  Client,
  Environment,
  LogLevel,
  OrdersController
} from "@paypal/paypal-server-sdk";

const app = express();
app.use(cors());
app.use(bodyParser.json());

const { PAYPAL_CLIENT_ID, PAYPAL_CLIENT_SECRET, PORT = 8080, PAYPAL_ENV = "SANDBOX" } = process.env;

const client = new Client({
  clientCredentialsAuthCredentials: {
    oAuthClientId: PAYPAL_CLIENT_ID,
    oAuthClientSecret: PAYPAL_CLIENT_SECRET,
  },
  timeout: 0,
  environment: PAYPAL_ENV.toUpperCase() === "LIVE" ? Environment.Live : Environment.Sandbox,
  logging: {
    logLevel: LogLevel.Info,
    logRequest: { logBody: true },
    logResponse: { logHeaders: true },
  },
});

const ordersController = new OrdersController(client);

app.post("/api/orders", async (req, res) => {
  try {
    const amount   = req.body?.amount ? String(req.body.amount) : "100.00";
    const currency = (req.body?.currency || "PHP").toUpperCase().replace(/[^A-Z]/g, "");
    const invoiceId = req.body?.invoiceId || `INV-${Date.now()}-${Math.floor(Math.random()*10000)}`;

    const payload = {
      body: {
        intent: "CAPTURE",
        purchaseUnits: [{
          invoiceId,
          amount: {
            currencyCode: currency,
            value: amount,
            breakdown: {
              itemTotal: { currencyCode: currency, value: amount }
            }
          },
          items: [{
            name: "Website Order",
            unitAmount: { currencyCode: currency, value: amount },
            quantity: "1",
            description: "Order",
            sku: "sku01",
          }],
        }],
      },
      prefer: "return=minimal",
    };

    const { body, ...httpResponse } = await ordersController.createOrder(payload);
    return res.status(httpResponse.statusCode).json(JSON.parse(body));
  } catch (error) {
    console.error("Failed to create order:", error);
    if (error instanceof ApiError) {
      return res.status(error.statusCode || 500).json(error.result);
    }
    res.status(500).json({ error: "Failed to create order." });
  }
});

app.post("/api/orders/:orderID/capture", async (req, res) => {
  try {
    const { orderID } = req.params;
    const payload = { id: orderID, prefer: "return=minimal" };
    const { body, ...httpResponse } = await ordersController.captureOrder(payload);
    return res.status(httpResponse.statusCode).json(JSON.parse(body));
  } catch (error) {
    console.error("Failed to capture order:", error);
    if (error instanceof ApiError) {
      return res.status(error.statusCode || 500).json(error.result);
    }
    res.status(500).json({ error: "Failed to capture order." });
  }
});

app.listen(PORT, () => {
  console.log(`Node server listening at http://localhost:${PORT}/`);
});
