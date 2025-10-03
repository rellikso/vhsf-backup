import "../scripts/csrf";
import { createRoot } from "react-dom/client";
import { createInertiaApp } from "@inertiajs/react";

const appName =
  window.document.getElementsByTagName("title")[0]?.innerText || "Laravel";

createInertiaApp({
  title: (title) => `${title} - ${appName}`,
  resolve: (name) =>
    require(
      `./Pages/${name.slice(0, 1).toLocaleLowerCase() + name.slice(1)}/${name}`,
    ),
  setup({ el, App, props }) {
    createRoot(el).render(<App {...props} />);
  },
  progress: {
    color: "#4B5563",
  },
});
