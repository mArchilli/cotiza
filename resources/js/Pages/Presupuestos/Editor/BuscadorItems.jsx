import TextInput from '@/Components/TextInput';
import { esSinRed, SIN_GUARDAR } from '@/lib/conexion';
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
    // El ítem que no se pudo agregar, para que "Probar de nuevo" lo repita.
    const [sinAgregar, setSinAgregar] = useState(null);
    const [intento, setIntento] = useState(0);
    const [abierto, setAbierto] = useState(false);
    const [activo, setActivo] = useState(0);
    const [agregando, setAgregando] = useState(false);
    const lista = useRef(null);
    const raiz = useRef(null);
    const entrada = useRef(null);

    const texto = q.trim();
    const alcanza = texto.length >= MINIMO;

    useEffect(() => {
        setFallo('');
        setSinAgregar(null);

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
                        : esSinRed(error)
                          ? 'No se pudo buscar porque no hay internet. Revisá la conexión y tocá Probar de nuevo.'
                          : 'No pudimos buscar. Probá de nuevo.',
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

    // Los resultados no se cierran al perder el foco (al bajar el teclado del
    // celular se siguen usando): solo al tocar fuera del buscador. Es "click" y
    // no "pointerdown" para que desplazar la página no los cierre.
    useEffect(() => {
        if (!abierto) return;

        const fuera = (e) => {
            if (!raiz.current.contains(e.target)) setAbierto(false);
        };

        document.addEventListener('click', fuera, true);

        return () => document.removeEventListener('click', fuera, true);
    }, [abierto]);

    // Lugar al final de la página para que el buscador pueda subir aunque el
    // presupuesto esté vacío. Sigue mientras haya resultados a la vista: si se
    // sacara al bajar el teclado, la página saltaría justo antes del toque.
    useEffect(() => {
        if (!abierto || !window.matchMedia('(max-width: 1023px)').matches) {
            return;
        }

        document.body.style.paddingBottom = '70vh';

        return () => {
            document.body.style.paddingBottom = '';
        };
    }, [abierto]);

    /** Deja el campo justo debajo de la barra superior. */
    const subir = () => {
        const barra = document.querySelector('[data-barra]');
        const arriba =
            entrada.current.getBoundingClientRect().top -
            (barra?.offsetHeight ?? 0) -
            8;

        window.scrollBy({
            top: arriba,
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)')
                .matches
                ? 'auto'
                : 'smooth',
        });
    };

    // Al abrirse el teclado cambia el alto visible: se vuelve a acomodar.
    useEffect(() => {
        const vista = window.visualViewport;
        if (!vista) return;

        let alto = vista.height;
        const cambio = () => {
            if (vista.height < alto && document.activeElement?.id === 'buscador') {
                subir();
            }
            alto = vista.height;
        };

        vista.addEventListener('resize', cambio);

        return () => vista.removeEventListener('resize', cambio);
    }, []);

    // Después de que la página ya tiene el lugar extra.
    const enfocado = () => {
        setAbierto(true);

        if (window.matchMedia('(max-width: 1023px)').matches) {
            requestAnimationFrame(subir);
        }
    };

    const agregar = async (item) => {
        if (agregando) return;

        setAgregando(true);
        setFallo('');
        setSinAgregar(null);

        try {
            await onAgregar(item.item_id);
            setQ('');
            setRespuesta(null);
            setAbierto(false);
        } catch (error) {
            setSinAgregar(item);
            setFallo(
                esSinRed(error)
                    ? SIN_GUARDAR
                    : 'No pudimos agregar el ítem. Probá de nuevo.',
            );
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
                const siguiente =
                    (activo + paso + resultados.length) % resultados.length;
                setActivo(siguiente);
                lista.current?.children[siguiente]?.scrollIntoView({
                    block: 'nearest',
                });
            }
        } else if (e.key === 'Enter') {
            e.preventDefault();

            // En el celular, "Buscar" del teclado solo lo baja: el ítem se
            // elige tocándolo. Con teclado de PC, Enter agrega el marcado.
            if (window.matchMedia('(pointer: coarse)').matches) {
                e.target.blur();
            } else if (visible && resultados?.[activo]) {
                agregar(resultados[activo]);
            }
        }
    };

    return (
        <div ref={raiz} className="relative">
            <label htmlFor="buscador" className="block text-lg font-bold">
                Buscá el ítem por código o por descripción
            </label>
            <p id="ayuda-buscador" className="mb-2 text-texto-600">
                Escribí al menos 2 letras
            </p>
            <TextInput
                ref={entrada}
                id="buscador"
                // Ni "name" ni "nombre": iPhone ofrece completar con un contacto.
                name="q-catalogo"
                type="search"
                inputMode="search"
                enterKeyHint="search"
                autoCorrect="off"
                autoCapitalize="none"
                spellCheck={false}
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
                onFocus={enfocado}
                onKeyDown={tecla}
                className="block h-14 w-full !text-xl [&::-webkit-search-cancel-button]:hidden"
            />
            {q !== '' && (
                <button
                    type="button"
                    onClick={() => {
                        setQ('');
                        setAbierto(false);
                        entrada.current.focus();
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
                                    onClick={() =>
                                        sinAgregar
                                            ? agregar(sinAgregar)
                                            : setIntento(intento + 1)
                                    }
                                    className="enlace"
                                >
                                    Probar de nuevo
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
