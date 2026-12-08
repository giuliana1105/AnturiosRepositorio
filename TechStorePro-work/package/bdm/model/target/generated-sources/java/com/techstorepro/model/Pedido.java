
package com.techstorepro.model;

import javax.persistence.Column;
import javax.persistence.GeneratedValue;
import javax.persistence.Id;
import javax.persistence.NamedQueries;
import javax.persistence.NamedQuery;
import javax.persistence.Table;
import javax.persistence.Version;
import org.hibernate.annotations.GenericGenerator;
import org.hibernate.annotations.Parameter;


/**
 * Pedido de una referencia tecnológica
 * 
 */
@javax.persistence.Entity(name = "Pedido")
@Table(name = "PEDIDO")
@NamedQueries({
    @NamedQuery(name = "Pedido.findByPersistenceId", query = "SELECT p\nFROM Pedido p\nWHERE p.persistenceId= :persistenceId\n"),
    @NamedQuery(name = "Pedido.findBySku", query = "SELECT p\nFROM Pedido p\nWHERE p.sku= :sku\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.findByCantidad", query = "SELECT p\nFROM Pedido p\nWHERE p.cantidad= :cantidad\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.findByDireccion", query = "SELECT p\nFROM Pedido p\nWHERE p.direccion= :direccion\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.findByCorreo", query = "SELECT p\nFROM Pedido p\nWHERE p.correo= :correo\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.findByEstado", query = "SELECT p\nFROM Pedido p\nWHERE p.estado= :estado\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.findByNota", query = "SELECT p\nFROM Pedido p\nWHERE p.nota= :nota\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.findByDisponible", query = "SELECT p\nFROM Pedido p\nWHERE p.disponible= :disponible\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.findByPrecioUnitario", query = "SELECT p\nFROM Pedido p\nWHERE p.precioUnitario= :precioUnitario\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.findByDescuento", query = "SELECT p\nFROM Pedido p\nWHERE p.descuento= :descuento\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.findBySubtotal", query = "SELECT p\nFROM Pedido p\nWHERE p.subtotal= :subtotal\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.findByImpuesto", query = "SELECT p\nFROM Pedido p\nWHERE p.impuesto= :impuesto\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.findByTotal", query = "SELECT p\nFROM Pedido p\nWHERE p.total= :total\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.findByReferencia", query = "SELECT p\nFROM Pedido p\nWHERE p.referencia= :referencia\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.findByGuia", query = "SELECT p\nFROM Pedido p\nWHERE p.guia= :guia\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.findByRecepcion", query = "SELECT p\nFROM Pedido p\nWHERE p.recepcion= :recepcion\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.find", query = "SELECT p\nFROM Pedido p\nORDER BY p.persistenceId"),
    @NamedQuery(name = "Pedido.countForFindBySku", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.sku= :sku\n"),
    @NamedQuery(name = "Pedido.countForFindByCantidad", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.cantidad= :cantidad\n"),
    @NamedQuery(name = "Pedido.countForFindByDireccion", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.direccion= :direccion\n"),
    @NamedQuery(name = "Pedido.countForFindByCorreo", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.correo= :correo\n"),
    @NamedQuery(name = "Pedido.countForFindByEstado", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.estado= :estado\n"),
    @NamedQuery(name = "Pedido.countForFindByNota", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.nota= :nota\n"),
    @NamedQuery(name = "Pedido.countForFindByDisponible", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.disponible= :disponible\n"),
    @NamedQuery(name = "Pedido.countForFindByPrecioUnitario", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.precioUnitario= :precioUnitario\n"),
    @NamedQuery(name = "Pedido.countForFindByDescuento", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.descuento= :descuento\n"),
    @NamedQuery(name = "Pedido.countForFindBySubtotal", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.subtotal= :subtotal\n"),
    @NamedQuery(name = "Pedido.countForFindByImpuesto", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.impuesto= :impuesto\n"),
    @NamedQuery(name = "Pedido.countForFindByTotal", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.total= :total\n"),
    @NamedQuery(name = "Pedido.countForFindByReferencia", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.referencia= :referencia\n"),
    @NamedQuery(name = "Pedido.countForFindByGuia", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.guia= :guia\n"),
    @NamedQuery(name = "Pedido.countForFindByRecepcion", query = "SELECT COUNT(p)\nFROM Pedido p\nWHERE p.recepcion= :recepcion\n"),
    @NamedQuery(name = "Pedido.countForFind", query = "SELECT COUNT(p)\nFROM Pedido p\n")
})
public class Pedido implements org.bonitasoft.engine.bdm.Entity
{

    @Id
    @GeneratedValue(generator = "default_bonita_seq_generator")
    @GenericGenerator(name = "default_bonita_seq_generator", strategy = "org.hibernate.id.enhanced.SequenceStyleGenerator", parameters = {
        @Parameter(name = "sequence_name", value = "hibernate_sequence")
    })
    private Long persistenceId;
    @Version
    private Long persistenceVersion;
    @Column(name = "SKU", nullable = false, length = 255)
    private String sku;
    @Column(name = "CANTIDAD", nullable = false)
    private Integer cantidad;
    @Column(name = "DIRECCION", nullable = false, length = 255)
    private String direccion;
    @Column(name = "CORREO", nullable = false, length = 255)
    private String correo;
    @Column(name = "ESTADO", nullable = false, length = 255)
    private String estado;
    @Column(name = "NOTA", nullable = false, length = 255)
    private String nota;
    @Column(name = "DISPONIBLE", nullable = false)
    private Boolean disponible;
    @Column(name = "PRECIOUNITARIO", nullable = false)
    private Double precioUnitario;
    @Column(name = "DESCUENTO", nullable = false)
    private Integer descuento;
    @Column(name = "SUBTOTAL", nullable = false)
    private Double subtotal;
    @Column(name = "IMPUESTO", nullable = false)
    private Double impuesto;
    @Column(name = "TOTAL", nullable = false)
    private Double total;
    @Column(name = "REFERENCIA", nullable = true, length = 255)
    private String referencia;
    @Column(name = "GUIA", nullable = true, length = 255)
    private String guia;
    @Column(name = "RECEPCION", nullable = true, length = 255)
    private String recepcion;

    public Pedido() {
    }

    public void setPersistenceId(Long persistenceId) {
        this.persistenceId = persistenceId;
    }

    public Long getPersistenceId() {
        return persistenceId;
    }

    public void setPersistenceVersion(Long persistenceVersion) {
        this.persistenceVersion = persistenceVersion;
    }

    public Long getPersistenceVersion() {
        return persistenceVersion;
    }

    public void setSku(String sku) {
        this.sku = sku;
    }

    public String getSku() {
        return sku;
    }

    public void setCantidad(Integer cantidad) {
        this.cantidad = cantidad;
    }

    public Integer getCantidad() {
        return cantidad;
    }

    public void setDireccion(String direccion) {
        this.direccion = direccion;
    }

    public String getDireccion() {
        return direccion;
    }

    public void setCorreo(String correo) {
        this.correo = correo;
    }

    public String getCorreo() {
        return correo;
    }

    public void setEstado(String estado) {
        this.estado = estado;
    }

    public String getEstado() {
        return estado;
    }

    public void setNota(String nota) {
        this.nota = nota;
    }

    public String getNota() {
        return nota;
    }

    public void setDisponible(Boolean disponible) {
        this.disponible = disponible;
    }

    public Boolean isDisponible() {
        return disponible;
    }

    public void setPrecioUnitario(Double precioUnitario) {
        this.precioUnitario = precioUnitario;
    }

    public Double getPrecioUnitario() {
        return precioUnitario;
    }

    public void setDescuento(Integer descuento) {
        this.descuento = descuento;
    }

    public Integer getDescuento() {
        return descuento;
    }

    public void setSubtotal(Double subtotal) {
        this.subtotal = subtotal;
    }

    public Double getSubtotal() {
        return subtotal;
    }

    public void setImpuesto(Double impuesto) {
        this.impuesto = impuesto;
    }

    public Double getImpuesto() {
        return impuesto;
    }

    public void setTotal(Double total) {
        this.total = total;
    }

    public Double getTotal() {
        return total;
    }

    public void setReferencia(String referencia) {
        this.referencia = referencia;
    }

    public String getReferencia() {
        return referencia;
    }

    public void setGuia(String guia) {
        this.guia = guia;
    }

    public String getGuia() {
        return guia;
    }

    public void setRecepcion(String recepcion) {
        this.recepcion = recepcion;
    }

    public String getRecepcion() {
        return recepcion;
    }

}
