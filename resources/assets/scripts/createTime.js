export class CreateTime {
  constructor(seconds) {
    this.seconds = seconds;
  }

  #addZeros(time) {
    return time < 10 ? `0${time}` : time;
  }

  #timeString() {
    const h = Math.floor(this.seconds / 60 / 60);
    const m = Math.floor(this.seconds / 60) - h * 60;
    const s = Math.floor(this.seconds % 60);

    return h ? h + ":" : "" + m + ":" + this.#addZeros(s);
  }

  get time() {
    return this.#timeString();
  }
}
