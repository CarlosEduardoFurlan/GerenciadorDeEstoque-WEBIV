<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProdutoRequest;
use App\Models\Categoria;
use App\Models\Produto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProdutoController extends Controller
{
    public function index(): View
    {
        $produtos = Produto::query()
            ->with('categoria')
            ->orderBy('descricao')
            ->orderBy('id')
            ->paginate(10);

        return view('produtos.index', compact('produtos'));
    }

    public function create(): View
    {
        $categorias = Categoria::query()
            ->orderBy('descricao')
            ->orderBy('id')
            ->get();

        return view('produtos.form', [
            'produto' => new Produto,
            'categorias' => $categorias,
        ]);
    }

    public function store(ProdutoRequest $request): RedirectResponse
    {
        $dados = $request->validated();
        unset($dados['arquivo'], $dados['remover_arquivo']);

        $caminhoArquivo = null;

        if ($request->hasFile('arquivo')) {
            $caminhoArquivo = $request->file('arquivo')->store('produtos', 'public');
            $dados['arquivo'] = $caminhoArquivo;
        }

        try {
            DB::transaction(function () use ($dados): void {
                Produto::create($dados);
            });
        } catch (Throwable $exception) {
            if ($caminhoArquivo !== null) {
                Storage::disk('public')->delete($caminhoArquivo);
            }

            throw $exception;
        }

        return to_route('produtos.index')
            ->with('success', 'Produto cadastrado com sucesso.');
    }

    public function show(Produto $produto): View
    {
        $produto->load('categoria');

        return view('produtos.show', compact('produto'));
    }

    public function edit(Produto $produto): View
    {
        $categorias = Categoria::query()
            ->orderBy('descricao')
            ->orderBy('id')
            ->get();

        return view('produtos.form', compact('produto', 'categorias'));
    }

    public function update(ProdutoRequest $request, Produto $produto): RedirectResponse
    {
        $dados = $request->validated();
        $removerArquivo = $request->boolean('remover_arquivo');
        unset($dados['arquivo'], $dados['remover_arquivo']);

        $arquivoAnterior = $produto->arquivo;
        $novoArquivo = null;
        $deveExcluirAnterior = false;

        if ($request->hasFile('arquivo')) {
            $novoArquivo = $request->file('arquivo')->store('produtos', 'public');
            $dados['arquivo'] = $novoArquivo;
            $deveExcluirAnterior = $arquivoAnterior !== null;
        } elseif ($removerArquivo && $arquivoAnterior !== null) {
            $dados['arquivo'] = null;
            $deveExcluirAnterior = true;
        }

        try {
            DB::transaction(function () use ($produto, $dados): void {
                $produto->update($dados);
            });
        } catch (Throwable $exception) {
            if ($novoArquivo !== null) {
                Storage::disk('public')->delete($novoArquivo);
            }

            throw $exception;
        }

        if ($deveExcluirAnterior && $arquivoAnterior !== null) {
            Storage::disk('public')->delete($arquivoAnterior);
        }

        return to_route('produtos.index')
            ->with('success', 'Produto atualizado com sucesso.');
    }

    public function destroy(Produto $produto): RedirectResponse
    {
        if ($produto->itensVenda()->exists()) {
            return to_route('produtos.index')->with('error', 'Este produto está vinculado a uma venda e não pode ser excluído.');
        }

        $arquivoAnterior = $produto->arquivo;

        DB::transaction(function () use ($produto): void {
            $produto->delete();
        });

        if ($arquivoAnterior !== null) {
            Storage::disk('public')->delete($arquivoAnterior);
        }

        return to_route('produtos.index')
            ->with('success', 'Produto excluído com sucesso.');
    }

    public function arquivo(Produto $produto): StreamedResponse
    {
        if (! $produto->possuiArquivo() || ! Storage::disk('public')->exists($produto->arquivo)) {
            abort(404);
        }

        return Storage::disk('public')->response($produto->arquivo);
    }
}
