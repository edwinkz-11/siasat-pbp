import { useState } from "react";
import {
  batalkanTagihanRequest,
  createTagihanRequest,
  listTagihanRequest,
  showTagihanRequest,
  updateTagihanRequest,
} from "../../../api/tagihan";
import Alert from "../../../components/ui/Alert";
import ConfirmableActions from "../../../components/ui/ConfirmableActions";
import DataTable from "../../../components/ui/DataTable";
import EmptyState from "../../../components/ui/EmptyState";
import FormCard from "../../../components/ui/FormCard";
import StatusBadge from "../../../components/ui/StatusBadge";
import useCrudPage from "../../../hooks/useCrudPage";
import TagihanDetail from "./TagihanDetail";
import TagihanForm from "./TagihanForm";
import { EMPTY_RINCIAN, JENIS_LABEL } from "./konstanta";
import { formatRupiah, formatTanggal } from "./format";

function toFormValues(tagihan) {
  return {
    nim: tagihan.nim,
    id_periode: String(tagihan.id_periode),
    jenis: tagihan.jenis,
    jatuh_tempo: tagihan.jatuh_tempo ?? "",
    detail: tagihan.detail.map((row) => ({
      nama_komponen: row.nama_komponen,
      nominal: String(row.nominal),
    })),
  };
}

function validate(values) {
  const errors = {};

  if (!values.nim) {
    errors.nim = ["Mahasiswa wajib dipilih."];
  }

  if (!values.id_periode) {
    errors.id_periode = ["Periode wajib dipilih."];
  }

  if (!values.jenis) {
    errors.jenis = ["Jenis tagihan wajib dipilih."];
  }

  const names = new Set();

  values.detail.forEach((row, index) => {
    const name = row.nama_komponen.trim();
    const nominal = Number(row.nominal);

    if (!name) {
      errors[`detail.${index}.nama_komponen`] = ["Nama komponen wajib diisi."];
    } else if (names.has(name.toLowerCase())) {
      errors[`detail.${index}.nama_komponen`] = [
        "Nama komponen sudah ada pada rincian lain.",
      ];
    }

    names.add(name.toLowerCase());

    if (row.nominal === "" || !Number.isFinite(nominal) || nominal <= 0) {
      errors[`detail.${index}.nominal`] = ["Nominal harus lebih dari nol."];
    } else if (nominal > 999999999) {
      errors[`detail.${index}.nominal`] = ["Nominal terlalu besar."];
    } else if (!/^\d+(\.\d{1,2})?$/.test(String(row.nominal))) {
      errors[`detail.${index}.nominal`] = [
        "Nominal maksimal dua angka di belakang koma.",
      ];
    }
  });

  return errors;
}

/**
 * Daftar tagihan sesuai filter dari halaman, formulir terbit atau ubah, dan detail satu tagihan.
 * Panel dipasang ulang lewat `key` setiap filter berganti, sehingga daftar dimuat ulang.
 * `filterSlot` adalah tempat filter di toolbar.
 */
function TagihanPanel({
  filters,
  defaultPeriode,
  mahasiswaOptions,
  periodeOptions,
  filterSlot,
}) {
  const [listRequest] = useState(() => () => listTagihanRequest(filters));
  const [detail, setDetail] = useState(null);

  const crud = useCrudPage({
    listRequest,
    createRequest: createTagihanRequest,
    updateRequest: updateTagihanRequest,
    idKey: "id_tagihan",
    emptyValues: {
      nim: "",
      id_periode: defaultPeriode,
      jenis: "REGISTRASI",
      jatuh_tempo: "",
      detail: [{ ...EMPTY_RINCIAN }],
    },
    toFormValues,
    validate,
  });

  const isEditing = crud.form?.mode === "edit";

  async function bukaDetail(id) {
    crud.setAlert(null);

    try {
      const response = await showTagihanRequest(id);

      crud.closeForm();
      setDetail(response.data);
    } catch (error) {
      crud.setAlert({ type: "danger", message: error.message });
    }
  }

  function bukaForm() {
    setDetail(null);
    crud.openCreateForm();
  }

  function bukaFormUbah(tagihan) {
    setDetail(null);
    crud.openEditForm(tagihan);
  }

  async function detailDiperbarui(data, message) {
    setDetail(data);
    crud.setAlert({ type: "success", message });

    try {
      await crud.reload();
    } catch (error) {
      crud.setAlert({ type: "danger", message: error.message });
    }
  }

  const columns = [
    {
      key: "tagihan",
      label: "Tagihan",
      render: (tagihan) => (
        <>
          <strong>{tagihan.no_tagihan}</strong>
          <span className="app-table-sub">
            {JENIS_LABEL[tagihan.jenis] ?? tagihan.jenis}
          </span>
        </>
      ),
    },
    {
      key: "mahasiswa",
      label: "Mahasiswa",
      render: (tagihan) => (
        <>
          <strong>{tagihan.nama}</strong>
          <span className="app-table-sub">
            {tagihan.nim}, {tagihan.nama_prodi}
          </span>
        </>
      ),
    },
    { key: "periode", label: "Periode" },
    {
      key: "total_tagihan",
      label: "Total",
      align: "right",
      render: (tagihan) => formatRupiah(tagihan.total_tagihan),
    },
    {
      key: "jatuh_tempo",
      label: "Jatuh tempo",
      render: (tagihan) => formatTanggal(tagihan.jatuh_tempo),
    },
    {
      key: "status",
      label: "Status",
      render: (tagihan) => (
        <>
          <StatusBadge status={tagihan.status} />
          {tagihan.va_aktif && (
            <span className="app-table-sub">VA {tagihan.va_aktif.nomor_va}</span>
          )}
        </>
      ),
    },
    {
      key: "aksi",
      label: "Aksi",
      render: (tagihan) => (
        <ConfirmableActions
          disabled={crud.isBusy}
          actions={[
            {
              key: "detail",
              label: "Detail",
              primary: true,
              onClick: () => bukaDetail(tagihan.id_tagihan),
            },
            ...(tagihan.status === "BELUM_LUNAS"
              ? [
                  {
                    key: "batal",
                    label: "Batalkan",
                    danger: true,
                    confirm: "Batalkan tagihan ini?",
                    onClick: () =>
                      crud.runAction(() =>
                        batalkanTagihanRequest(tagihan.id_tagihan),
                      ),
                  },
                ]
              : []),
          ]}
        />
      ),
    },
  ];

  return (
    <div className="app-stack">
      <div className="app-toolbar">
        <button
          type="button"
          className="app-button"
          onClick={bukaForm}
          disabled={crud.form !== null}
        >
          Terbitkan tagihan
        </button>
      </div>

      {filterSlot}

      {crud.alert && <Alert type={crud.alert.type}>{crud.alert.message}</Alert>}

      {crud.form && (
        <FormCard
          title={isEditing ? "Ubah rincian tagihan" : "Terbitkan tagihan"}
          submitLabel={isEditing ? "Simpan perubahan" : "Terbitkan tagihan"}
          isSubmitting={crud.isSubmitting}
          onSubmit={crud.handleSubmit}
          onCancel={crud.closeForm}
        >
          <TagihanForm
            crud={crud}
            isEditing={isEditing}
            mahasiswaOptions={mahasiswaOptions}
            periodeOptions={periodeOptions}
          />
        </FormCard>
      )}

      {detail && (
        <TagihanDetail
          key={detail.id_tagihan}
          detail={detail}
          onClose={() => setDetail(null)}
          onEdit={bukaFormUbah}
          onUpdated={detailDiperbarui}
          onError={(message) => crud.setAlert({ type: "danger", message })}
        />
      )}

      {crud.isLoading && <EmptyState text="Memuat data tagihan..." />}

      {crud.loadError && <Alert>{crud.loadError}</Alert>}

      {crud.items?.length === 0 && (
        <EmptyState
          icon="billing"
          title="Belum ada tagihan"
          text="Tidak ada tagihan yang cocok dengan filter ini. Klik Terbitkan tagihan untuk membuat yang pertama."
        />
      )}

      {crud.items?.length > 0 && (
        <DataTable
          columns={columns}
          rows={crud.items}
          getRowKey={(tagihan) => tagihan.id_tagihan}
          minWidth={960}
        />
      )}
    </div>
  );
}

export default TagihanPanel;
