package com.example.BugTrackingSystem.model;

import lombok.AllArgsConstructor;
import lombok.Data;
import lombok.NoArgsConstructor;

import javax.persistence.*;
import javax.validation.constraints.NotNull;
import java.time.LocalTime;

import static javax.persistence.GenerationType.IDENTITY;

@Data
@AllArgsConstructor
@NoArgsConstructor
@Entity
@Table(name = "requests")
public class Request {
    @Id
    @GeneratedValue(strategy = IDENTITY)
    private Long requestId;

    @ManyToOne
    @JoinColumn(name = "user_user_id")
    private User user;

    private String requestDescription;

    @NotNull
    private RequestType requestType;

    private LocalTime requestTime = LocalTime.now();

    /** Populated by the JOIN in RequestRepositoryImpl.findAllRequests(); not persisted. */
    @Transient
    private String requesterName;
}
