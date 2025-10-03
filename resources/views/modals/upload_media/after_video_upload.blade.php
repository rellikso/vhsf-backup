<div class="after-upload-video modal-component">
  <div class="modal-component__modal modal-component__modal--no-full">
    <button class="after-upload-video__close modal-component__close modal-component__close--top-16">
      <img src="{{ staticAsset('/images/cross.svg') }}" alt="cross">
    </button>
    <h2 class="modal-component__title">You have successfully uploaded your video.</h2>
    <p class="modal-component__text">We’re currently processing your video. You can find the status in your content library. Once we’re done processing, you can create additional reels.</p>
    <button class="regular-button regular-button--light after-upload-video__button modal-component__button modal-component__button--mb-16" id="afterVideoUpload" type="button" >Upload another video</button>
    <a class="regular-button regular-button--dark modal-component__button" href="{{route("videos")}}">Go to content library</a>
  </div>
</div>
<script>
  function closeThisModal(e){let o=document.querySelector(e);o&&o.addEventListener("click",()=>{document.querySelector(".after-upload-video").remove(),document.body.removeAttribute("style")},!1)}document.body.style.overflow="hidden",closeThisModal(".after-upload-video__close"),closeThisModal(".after-upload-video__button");
</script>