
package com.techstorepro.model;

import java.util.List;
import org.bonitasoft.engine.bdm.dao.BusinessObjectDAO;

public interface PedidoDAO
    extends BusinessObjectDAO
{


    public Pedido findByPersistenceId(Long persistenceId);

    public List<Pedido> findBySku(String sku, int startIndex, int maxResults);

    public List<Pedido> findByCantidad(Integer cantidad, int startIndex, int maxResults);

    public List<Pedido> findByDireccion(String direccion, int startIndex, int maxResults);

    public List<Pedido> findByCorreo(String correo, int startIndex, int maxResults);

    public List<Pedido> findByEstado(String estado, int startIndex, int maxResults);

    public List<Pedido> findByNota(String nota, int startIndex, int maxResults);

    public List<Pedido> findByDisponible(Boolean disponible, int startIndex, int maxResults);

    public List<Pedido> findByPrecioUnitario(Double precioUnitario, int startIndex, int maxResults);

    public List<Pedido> findByDescuento(Integer descuento, int startIndex, int maxResults);

    public List<Pedido> findBySubtotal(Double subtotal, int startIndex, int maxResults);

    public List<Pedido> findByImpuesto(Double impuesto, int startIndex, int maxResults);

    public List<Pedido> findByTotal(Double total, int startIndex, int maxResults);

    public List<Pedido> findByReferencia(String referencia, int startIndex, int maxResults);

    public List<Pedido> findByGuia(String guia, int startIndex, int maxResults);

    public List<Pedido> findByRecepcion(String recepcion, int startIndex, int maxResults);

    public List<Pedido> find(int startIndex, int maxResults);

    public Long countForFindBySku(String sku);

    public Long countForFindByCantidad(Integer cantidad);

    public Long countForFindByDireccion(String direccion);

    public Long countForFindByCorreo(String correo);

    public Long countForFindByEstado(String estado);

    public Long countForFindByNota(String nota);

    public Long countForFindByDisponible(Boolean disponible);

    public Long countForFindByPrecioUnitario(Double precioUnitario);

    public Long countForFindByDescuento(Integer descuento);

    public Long countForFindBySubtotal(Double subtotal);

    public Long countForFindByImpuesto(Double impuesto);

    public Long countForFindByTotal(Double total);

    public Long countForFindByReferencia(String referencia);

    public Long countForFindByGuia(String guia);

    public Long countForFindByRecepcion(String recepcion);

    public Long countForFind();

    public Pedido newInstance(String sku, Integer cantidad, String direccion, String correo, String estado, String nota, Boolean disponible, Double precioUnitario, Integer descuento, Double subtotal, Double impuesto, Double total);

}
