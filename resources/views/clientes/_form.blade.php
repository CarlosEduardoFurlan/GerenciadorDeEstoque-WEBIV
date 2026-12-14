<div class="mb-3">
    <label for="nome" class="form-label">Nome</label>
    <input
        id="nome"
        name="nome"
        type="text"
        maxlength="255"
        required
        value="{{ old('nome', $cliente->nome) }}"
        class="form-control @error('nome') is-invalid @enderror"
    >
    @error('nome')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="documento" class="form-label">Documento</label>
        <input
            id="documento"
            name="documento"
            type="text"
            maxlength="30"
            required
            value="{{ old('documento', $cliente->documento) }}"
            class="form-control @error('documento') is-invalid @enderror"
        >
        @error('documento')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label for="telefone" class="form-label">Telefone</label>
        <input
            id="telefone"
            name="telefone"
            type="text"
            maxlength="30"
            required
            value="{{ old('telefone', $cliente->telefone) }}"
            class="form-control @error('telefone') is-invalid @enderror"
        >
        @error('telefone')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mb-3">
    <label for="email" class="form-label">E-mail</label>
    <input
        id="email"
        name="email"
        type="email"
        maxlength="255"
        required
        value="{{ old('email', $cliente->email) }}"
        class="form-control @error('email') is-invalid @enderror"
    >
    @error('email')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="endereco" class="form-label">Endereço</label>
    <input
        id="endereco"
        name="endereco"
        type="text"
        maxlength="255"
        required
        value="{{ old('endereco', $cliente->endereco) }}"
        class="form-control @error('endereco') is-invalid @enderror"
    >
    @error('endereco')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
