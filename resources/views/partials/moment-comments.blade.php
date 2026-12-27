<dialog class="sheet comment-sheet" id="moment-comments" aria-labelledby="comments-heading">
    <div class="dialog-heading">
      <h2 id="comments-heading">Komentar</h2>
      <button type="button" class="icon-btn" data-close aria-label="Tutup komentar" autofocus><i data-lucide="x"
          aria-hidden="true"></i></button>
    </div>
    <p class="muted small-text" id="comment-status" role="status"></p>
    <div class="comment-list" id="comment-list"></div>
    <button type="button" class="btn-light full" data-action="comments-more" hidden>Muat komentar sebelumnya</button>
    @auth
      <form id="comment-form">
        <input type="hidden" name="reply_to">
        <button type="button" class="reply-context" id="comment-reply" hidden></button>
        <label>Komentarmu
          <textarea name="body" maxlength="500" rows="2" required aria-describedby="comment-audience"></textarea>
        </label>
        <p class="muted small-text" id="comment-audience">Komentarmu mengikuti audiens momen ini.</p>
        <div class="form-error" role="alert" hidden></div>
        <button type="submit" class="btn-primary"><i data-lucide="send" aria-hidden="true"></i>Kirim komentar</button>
      </form>
    @else
      <a class="btn-light full" href="/login">Masuk untuk berkomentar</a>
    @endauth
  </dialog>
