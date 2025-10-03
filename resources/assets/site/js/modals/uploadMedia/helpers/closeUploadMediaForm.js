import { Request } from "../../../../../scripts/";

export function closeUploadMediaForm({ id, type, path, container }) {
  const formData = new FormData();

  formData.append(
    "token",
    document.querySelector("#uploadFormVideoToken").value,
  );
  formData.append("video_id", id);
  formData.append("video_type", type);
  formData.append("path", path);

  Request.post({ url: "/deletevideo", data: formData });

  document.body.removeAttribute("style");
  container.remove();
}
