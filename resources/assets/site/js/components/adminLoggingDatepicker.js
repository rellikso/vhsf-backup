import pickmeup from "pickmeup";

export function adminLoggingDatePicker() {
  if (document.querySelector("#adminLoggingDatepicker")) {
    pickmeup("#adminLoggingDatepicker", {
      default_date: true,
      hide_on_select: true,
      min: minimalDateForDatepicker,
      max: new Date(),
      date: currentDateForDatepicker,
      format: "Y-m-d",
    });
  }
}
