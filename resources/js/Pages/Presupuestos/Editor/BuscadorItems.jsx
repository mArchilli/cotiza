import TextInput from '@/Components/TextInput';
import { formatPesos } from '@/lib/formato';
import axios from 'axios';
import { AnimatePresence, motion } from 'framer-motion';
import { useEffect, useRef, useState } from 'react';

const PAUSA_MS = 350;
const MINIMO = 2;

// Un carácter por carácter: las posiciones coinciden con las del texto original.
const plano = (texto) =>
    Array.from(texto, (c) => c.normalize('NFD')[0].toLowerCase()).join('');

/** Marca en el texto las palabras buscadas, sin importar tildes ni mayúsculas. */
function Resaltado({ texto, palabras }) {
    const base = plano(texto);
    const marcas = new Array(base.length).fill(false);

    for (const palabra of palabras) {
        for (
            let i = base.indexOf(palabra);
            i >= 0;
            i = base.indexOf(palabra, i + 1)
        ) {
            marcas.fill(true, i, i + palabra.length);
        }
    }

    const letras = Array.from(texto);
    const tramos = [];

    letras.forEach((letra, i) => {
        const ultimo = tramos[tramos.length - 1];

        if (ultimo && ultimo.marcado === marcas[i]) {
            ultimo.texto += letra;
        } else {
            tramos.push({ texto: letra, marcado: marcas[i] });
        }
    });

    return tramos.map((t, i) =>
        t.marcado ? (
            <mark key={i} className="rounded bg-alerta-200 text-inherit">
                {t.texto}
            </mark>
        ) : (
            t.texto
        ),
    );
}

export default function BuscadorItems({ presupuestoId, onAgregar }) {
    const [q, setQ] = useState('');
    const [respuesta, setRespuesta] = useState(null);
    const [fallo, setFallo] = useState('');
    const [intento, setIntento] = useState(0);
    const [abierto, setAbierto] = useState(false);
    const [activo, setActivo] = useState(0);
    const [agregando, setAgregando] = useState(false);
    const lista = useRef(null);

    const texto = q.trim();
    const alcanza = texto.length >= MINIMO;

    useEffect(() => {
        setFallo('');

        if (!alcanza) return;

        // Si se sigue escribiendo, se cancelan la espera y el pedido en curso.
        const control = new AbortController();
        const espera = setTimeout(async () => {
            try {
                const { data } = await axios.get(
                    route('presupuestos.catalogo', presupuestoId),
                    { params: { q: texto }, signal: control.signal },
                );
                setRespuesta({ q: texto, items: data.resultados });
                setActivo(0);
            } catch (error) {
                if (control.signal.aborted) return;

                setFallo(
                    error.response?.status === 429
                        ? 'Estás buscando muy rápido. Esperá un momento.'
                        : 'No pudimos buscar. Revisá la conexión.',
                );
            }
        }, PAUSA_MS);

        return () => {
            clearTimeout(espera);
            control.abort();
        };
    }, [texto, alcanza, presupuestoId, intento]);

    // Solo se muestran resultados de lo que está escrito ahora.
    const resultados = respuesta?.q === texto ? respuesta.items : null;
    const cargando = alcanza && !resultados && !fallo;
    const visible = abierto && alcanza;
    const palabras = plano(texto).split(/\s+/).filter(Boolean);

    useEffect(() => {
        lista.current
            ?.querySelector('[aria-selected="true"]')
            ?.scrollIntoView({ block: 'nearest' });
    }, [activo]);

    const agregar = async (item) => {
        if (agregando) return;

        setAgregando(true);

        try {
            await onAgregar(item.item_id);
            setQ('');
            setRespuesta(null);
            setAbierto(false);
        } catch (error) {
            setFallo('No pudimos agregar el ítem. Probá de nuevo.');
        } finally {
            setAgregando(false);
        }
    };

    const tecla = (e) => {
        if (e.key === 'Escape') {
            e.preventDefault();
            setAbierto(false);
        } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            setAbierto(true);

            if (resultados?.length) {
                const paso = e.key === 'ArrowDown' ? 1 : -1;
                setActivo(
                    (activo + paso + resultados.length) % resultados.length,
                );
            }
        } else if (e.key === 'Enter') {
            e.preventDefault();

            if (visible && resultados?.[activo]) agregar(resultados[activo]);
        }
    };

    return (
        <div className="relative">
            <label htmlFor="buscador" className="block text-lg font-bold">
                Buscá el ítem por código o por nombre
            </label>
            <p id="ayuda-buscador" className="mb-2 text-texto-600">
                Escribí al menos 2 letras
            </p>
            <TextInput
                id="buscador"
                type="search"
                role="combobox"
                aria-expanded={visible}
                aria-controls="resultados"
                aria-describedby="ayuda-buscador"
                aria-autocomplete="list"
                aria-activedescendant={
                    visible && resultados?.length
                        ? `resultado-${activo}`
                        : undefined
                }
                autoComplete="off"
                value={q}
                onChange={(e) => {
                    setQ(e.target.value);
                    setAbierto(true);
                }}
                onFocus={() => setAbierto(true)}
                onBlur={() => setAbierto(false)}
                onKeyDown={tecla}
                className="block h-14 w-full !text-xl [&::-webkit-search-cancel-button]:hidden"
            />
            {q !== '' && (
                <button
                    type="button"
                    onClick={() => {
                        setQ('');
                        document.getElementById('buscador').focus();
                    }}
                    className="enlace"
                >
                    Borrar lo escrito
                </button>
            )}

            <AnimatePresence>
                {visible && (
                    <motion.div
                        initial={{ opacity: 0, y: -6 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={{ opacity: 0, y: -6 }}
                        transition={{ duration: 0.15 }}
                        // El clic en la lista no le saca el foco al buscador.
                        onMouseDown={(e) => e.preventDefault()}
                        className="mt-2"
                    >
                        {cargando && (
                            <p
                                role="status"
                                className="flex items-center gap-2 p-4"
                            >
                                <span className="h-4 w-4 animate-spin rounded-full border-2 border-superficie-400 border-t-acento-600 motion-reduce:animate-none" />
                                Buscando…
                            </p>
                        )}

                        {fallo && (
                            <p role="alert" className="p-4 font-bold text-peligro-700">
                                {fallo}{' '}
                                <button
                                    type="button"
                                    onClick={() => setIntento(intento + 1)}
                                    className="enlace"
                                >
                                    Reintentar
                                </button>
                            </p>
                        )}

                        {resultados?.length === 0 && !fallo && (
                            <p
                                role="status"
                                className="p-4 font-bold"
                            >
                                No encontramos ese ítem. Probá con otra palabra.
                            </p>
                        )}

                        <ul
                            id="resultados"
                            role="listbox"
                            ref={lista}
                            className="space-y-3"
                        >
                            {resultados?.map((item, i) => (
                                <li
                                    key={item.item_id}
                                    id={`resultado-${i}`}
                                    role="option"
                                    aria-selected={i === activo}
                                    onClick={() => agregar(item)}
                                    onMouseMove={() => setActivo(i)}
                                    className={`flex cursor-pointer flex-col gap-2 rounded-xl border-2 p-4 sm:flex-row sm:justify-between sm:gap-4 ${i === activo ? 'border-primario-700 bg-primario-50' : 'border-superficie-400 bg-superficie-50'}`}
                                >
                                    <div className="min-w-0">
                                        <p className="break-words text-lg font-bold">
                                            <span className="me-2 font-bold tabular-nums">
                                                <Resaltado
                                                    texto={item.codigo}
                                                    palabras={palabras}
                                                />
                                            </span>
                                            <Resaltado
                                                texto={item.designacion}
                                                palabras={palabras}
                                            />
                                        </p>
                                        <p className="text-xs text-texto-600">
                                            {item.rubro}
                                            {item.subgrupo &&
                                                ` · ${item.subgrupo}`}
                                        </p>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-2 sm:flex-col sm:items-end sm:gap-1">
                                        <span className="text-xl font-bold tabular-nums text-acento-700">
                                            {item.precio === null
                                                ? 'Sin precio en la lista'
                                                : formatPesos(item.precio)}
                                        </span>
                                        <span className="text-xs text-texto-600">
                                            por {item.unidad ?? '—'}
                                        </span>
                                        {item.agregado && (
                                            <span className="rounded-full bg-exito-100 px-2 py-0.5 text-xs font-bold text-exito-800">
                                                Ya agregado
                                            </span>
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}
