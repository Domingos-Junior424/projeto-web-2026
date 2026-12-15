<?php
// Fim das páginas do admin
?>
    </div>
  </main>

  <dialog id="confirmar-apagar" aria-labelledby="confirmar-titulo"
          class="w-full max-w-md rounded-lg p-0 text-texto shadow-xl backdrop:bg-slate-900/60">
    <div class="p-6">
      <h2 id="confirmar-titulo" class="font-titulo text-xl font-bold">Apagar</h2>
      <p class="mt-3 text-sm">Tem a certeza que quer apagar <strong id="confirmar-nome"></strong>?</p>
      <p id="confirmar-aviso" class="mt-1 text-sm text-slate-600">Não se pode desfazer.</p>
      <div class="mt-6 flex justify-end gap-3">
        <button type="button" id="confirmar-cancelar" class="rounded border border-slate-300 px-4 py-2 text-sm hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-foco">Cancelar</button>
        <button type="button" id="confirmar-ok" class="rounded bg-red-700 px-4 py-2 text-sm font-medium text-white hover:bg-red-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-foco focus-visible:ring-offset-2">Apagar</button>
      </div>
    </div>
  </dialog>

  <script src="<?= ADMIN_URL ?>js/confirmar.js"></script>
</body>
</html>