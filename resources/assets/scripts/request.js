import axios from "axios";

export class Request {
  static async get({ url, params = null, signal = null }) {
    const config = {
      method: "get",
      url,
    };

    if (params) {
      config.params = params;
    }

    if (signal) {
      config.signal = signal;
    }

    try {
      return {
        ok: true,
        data: (await axios(config)).data,
      };
    } catch (error) {
      return { ok: false, data: error };
    }
  }

  static async post({
    url,
    data,
    params = null,
    signal = null,
    onUploadProgress = null,
  }) {
    const config = {
      method: "post",
      url,
      data,
    };

    if (params) {
      config.params = params;
    }

    if (signal) {
      config.signal = signal;
    }

    if (onUploadProgress) {
      config.onUploadProgress = onUploadProgress;
    }

    try {
      return {
        ok: true,
        data: (await axios(config)).data,
      };
    } catch (error) {
      return { ok: false, data: error };
    }
  }
}
