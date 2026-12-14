<?php

use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\ContaPagarController;
use App\Http\Controllers\ContaReceberController;
use App\Http\Controllers\FormaPagamentoController;
use App\Http\Controllers\FornecedorController;
use App\Http\Controllers\ProdutoController;
use App\Http\Controllers\VendaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('dashboard');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/categorias', [CategoriaController::class, 'index'])->name('categorias.index');
    Route::get('/categorias/nova', [CategoriaController::class, 'create'])->name('categorias.create');
    Route::post('/categorias', [CategoriaController::class, 'store'])->name('categorias.store');
    Route::get('/categorias/{categoria}/editar', [CategoriaController::class, 'edit'])->name('categorias.edit');
    Route::put('/categorias/{categoria}', [CategoriaController::class, 'update'])->name('categorias.update');
    Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy'])->name('categorias.destroy');

    Route::get('/clientes', [ClienteController::class, 'index'])->name('clientes.index');
    Route::get('/clientes/novo', [ClienteController::class, 'create'])->name('clientes.create');
    Route::post('/clientes', [ClienteController::class, 'store'])->name('clientes.store');
    Route::get('/clientes/{cliente}', [ClienteController::class, 'show'])->name('clientes.show');
    Route::get('/clientes/{cliente}/editar', [ClienteController::class, 'edit'])->name('clientes.edit');
    Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');
    Route::delete('/clientes/{cliente}', [ClienteController::class, 'destroy'])->name('clientes.destroy');

    Route::get('/compras', [CompraController::class, 'index'])->name('compras.index');
    Route::get('/compras/nova', [CompraController::class, 'create'])->name('compras.create');
    Route::post('/compras', [CompraController::class, 'store'])->name('compras.store');
    Route::get('/compras/{compra}', [CompraController::class, 'show'])->name('compras.show');

    Route::get('/vendas', [VendaController::class, 'index'])->name('vendas.index');
    Route::get('/vendas/nova', [VendaController::class, 'create'])->name('vendas.create');
    Route::post('/vendas', [VendaController::class, 'store'])->name('vendas.store');
    Route::get('/vendas/{venda}', [VendaController::class, 'show'])->name('vendas.show');

    Route::get('/contas-receber/relatorio', [ContaReceberController::class, 'relatorio'])->name('contas-receber.relatorio');
    Route::get('/contas-receber', [ContaReceberController::class, 'index'])->name('contas-receber.index');
    Route::get('/contas-receber/{contaReceber}/baixa', [ContaReceberController::class, 'formularioBaixa'])->name('contas-receber.baixa.form');
    Route::patch('/contas-receber/{contaReceber}/baixa', [ContaReceberController::class, 'baixar'])->name('contas-receber.baixa');

    Route::get('/contas-pagar', [ContaPagarController::class, 'index'])->name('contas-pagar.index');
    Route::get('/contas-pagar/{contaPagar}/baixa', [ContaPagarController::class, 'formularioBaixa'])->name('contas-pagar.baixa.form');
    Route::patch('/contas-pagar/{contaPagar}/baixa', [ContaPagarController::class, 'baixar'])->name('contas-pagar.baixa');

    Route::get('/produtos', [ProdutoController::class, 'index'])->name('produtos.index');
    Route::get('/produtos/novo', [ProdutoController::class, 'create'])->name('produtos.create');
    Route::post('/produtos', [ProdutoController::class, 'store'])->name('produtos.store');
    Route::get('/produtos/{produto}', [ProdutoController::class, 'show'])->name('produtos.show');
    Route::get('/produtos/{produto}/arquivo', [ProdutoController::class, 'arquivo'])->name('produtos.arquivo');
    Route::get('/produtos/{produto}/editar', [ProdutoController::class, 'edit'])->name('produtos.edit');
    Route::put('/produtos/{produto}', [ProdutoController::class, 'update'])->name('produtos.update');
    Route::delete('/produtos/{produto}', [ProdutoController::class, 'destroy'])->name('produtos.destroy');

    Route::get('/formas-pagamento', [FormaPagamentoController::class, 'index'])->name('formas-pagamento.index');
    Route::get('/formas-pagamento/novo', [FormaPagamentoController::class, 'create'])->name('formas-pagamento.create');
    Route::post('/formas-pagamento', [FormaPagamentoController::class, 'store'])->name('formas-pagamento.store');
    Route::get('/formas-pagamento/{formaPagamento}', [FormaPagamentoController::class, 'show'])->name('formas-pagamento.show');
    Route::get('/formas-pagamento/{formaPagamento}/editar', [FormaPagamentoController::class, 'edit'])->name('formas-pagamento.edit');
    Route::put('/formas-pagamento/{formaPagamento}', [FormaPagamentoController::class, 'update'])->name('formas-pagamento.update');
    Route::delete('/formas-pagamento/{formaPagamento}', [FormaPagamentoController::class, 'destroy'])->name('formas-pagamento.destroy');

    Route::get('/fornecedor/listar', [FornecedorController::class, 'listar']);
    Route::get('/fornecedor/novo', [FornecedorController::class, 'novo']);
    Route::post('/fornecedor/salvar', [FornecedorController::class, 'salvar']);
    Route::get('/fornecedor/editar/{id}', [FornecedorController::class, 'editar']);
    Route::get('/fornecedor/excluir/{id}', [FornecedorController::class, 'excluir']);
});

require __DIR__.'/auth.php';
